<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Cissee\Webtrees\Module\Gov4Webtrees\Model\GovHierarchyUtils;
use Cissee\Webtrees\Module\Gov4Webtrees\Model\GovHierarchyRequest;
use Cissee\Webtrees\Module\Gov4Webtrees\Model\GovHierarchyRequestArgs;
use Cissee\Webtrees\Module\Gov4Webtrees\GovObject;
use Cissee\Webtrees\Module\Gov4Webtrees\Model\JulianDayInterval;
use RuntimeException;
use Illuminate\Support\Collection;
use Fisharebest\Localization\Locale;
use Fisharebest\Webtrees\I18N;

// Lookup adapted from GovHierarchyUtils::hierarchies(), Richard Cissée, GPL-3.0-or-later.
// Inspected upstream: vesta_gov4webtrees 3d37f758a964e0fdd93104f05ee17cc0ea2e3db4.
// Autoload ONLY after the optional provider has been found.
final class VestaGovBridge extends GovHierarchyUtils
{
    // GOV4Webtrees groups these political/administrative units with organizations.
    // Do not exclude a Regierungsbezirk (46) or municipal association from its path.
    // Forestry, religious bodies and supranational organizations are not added.
    private const POLITICAL_ORGANIZATIONS = [1, 46, 48, 52, 73, 77, 94, 127, 144, 148,
        156, 161, 164, 177, 178, 179, 184, 216, 247, 262];
    private float $deadline;
    private int $objects = 0;
    /** @var array<string,GovObject|null> Public, date-independent objects; this request only. */
    private array $objectCache = [];
    /** @var list<string> */
    private array $path = [];

    /** @return Collection<int,\Cissee\Webtrees\Module\Gov4Webtrees\Model\GovHierarchy> */
    protected function getHierarchies(GovHierarchyRequest $request, bool $isHead, GovHierarchyRequestArgs $args): Collection
    {
        $id = $request->govId();
        if ($id === null) {
            return parent::getHierarchies($request, $isHead, $args);
        }
        if (in_array($id, $this->path, true) || count($this->path) >= 24) {
            throw new RuntimeException('Cyclic or excessive GOV hierarchy.');
        }
        $this->path[] = $id;
        try {
            $rows = parent::getHierarchies($request, $isHead, $args);
            if ($rows->count() > 64) {
                throw new RuntimeException('Too many GOV variants.');
            }
            return $rows;
        } finally {
            array_pop($this->path);
        }
    }

    /** Keep administrative alternatives instead of the provider's lowest-ID tie breaker.
     *  @return Collection<int,GovHierarchyRequest>
     */
    public function parentIntervals(GovObject $gov, JulianDayInterval $interval): Collection
    {
        $properties = $gov->getParents();
        $parents = [];
        $sticky = [];
        foreach ($properties as $property) {
            $id = $property->getProp();
            $parent = $this->retrieveGovObject($id);
            if ($parent !== null) {
                $parents[$id] = $parent;
                $properties = array_merge($properties, $parent->getTypes());
            }
            if ($property->getSticky()) {
                $sticky[$id] = true;
            }
        }
        $result = [];
        foreach (self::collectAndFillIntervals($properties, $interval) as $part) {
            $matches = [];
            foreach ($gov->getParents() as $property) {
                $id = $property->getProp();
                if (!isset($parents[$id]) || !$property->getInterval()->includes($part)
                    || (!$property->getSticky() && isset($sticky[$id]))) {
                    continue;
                }
                $type = self::getRelevantTypeData($parents[$id], $part);
                if ($type['typeLevel'] % 4 >= 2 || in_array($type['type'], self::POLITICAL_ORGANIZATIONS, true)) {
                    $matches[$id] = new GovHierarchyRequest($id, $type['type'],
                        $property->getSticky() || $type['typeLevel'] > 3, $part);
                }
            }
            array_push($result, ...($matches === [] ? [new GovHierarchyRequest(null, null, false, $part)]
                : array_values($matches)));
            if (count($result) > 64) {
                throw new RuntimeException('Too many GOV parents.');
            }
        }
        return new Collection($result);
    }

    public function setDeadline(float $deadline): void
    {
        $this->deadline = $deadline;
    }

    protected function retrieveGovObject(string $id): ?GovObject
    {
        if (microtime(true) > $this->deadline) {
            throw new RuntimeException('GOV lookup budget exceeded.');
        }
        if (!array_key_exists($id, $this->objectCache)) {
            if (++$this->objects > 256) {
                throw new RuntimeException('GOV lookup budget exceeded.');
            }
            $this->objectCache[$id] = parent::retrieveGovObject($id);
        }
        return $this->objectCache[$id];
    }

    public function initArgs(): GovHierarchyRequestArgs
    {
        // Never substitute local GEDCOM names or links without core permission checks.
        $locale = Locale::create(I18N::languageTag());
        return new GovHierarchyRequestArgs($locale, self::getResolvedLanguages($this->module, $locale),
            self::getResolvedLanguagesForTypes($this->module, $locale), true, 0, true, true);
    }

    /** @param array{int,int} $period
     *  @return list<array{label:string,period:array{int,int},modified:bool}>
     */
    public function lookup(string $id, array $period): array
    {
        $gov = $this->retrieveGovObject($id);
        if ($gov === null) {
            return [];
        }
        $interval = new JulianDayInterval($period[0], $period[1] + 1);
        $args = $this->initArgs();
        $result = [];
        foreach (self::collectAndFillIntervals($gov->getTypes(), $interval) as $part) {
            $type = self::getRelevantTypeData($gov, $part);
            // A cemetery/building can be the starting place. Only its parents
            // must belong to the political/administrative hierarchy.
            if ($type['type'] === null) {
                continue; // No recorded active object type in this interval.
            }
            $request = new GovHierarchyRequest($id, $type['type'], $type['typeLevel'] > 3, $part);
            foreach ($this->getHierarchies($request, true, $args) as $hierarchy) {
                if (count($result) >= 64) {
                    throw new RuntimeException('Too many GOV variants.');
                }
                $label = trim(html_entity_decode(strip_tags($hierarchy->labelsHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($label === '' || strlen($label) > 8192) {
                    continue;
                }
                $valid = $hierarchy->interval();
                $result[] = ['label' => $label,
                    'period' => [max($period[0], $valid->getFrom() ?? $period[0]),
                        min($period[1], ($valid->getToExclusively() ?? ($period[1] + 1)) - 1)],
                    'modified' => $hierarchy->hasLocalModifications()];
            }
        }
        return $result;
    }
}
