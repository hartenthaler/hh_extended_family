<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Find a documented common ancestor; never interpret an absent proof as unrelated. */
final class BloodRelationships
{
    /** @var array<string,array<string,Individual>> */
    private array $parents = [];
    /** @var array<string,bool> */
    private array $results = [];

    public function __construct(
        private readonly Individual $proband,
        private readonly VisibleBiologicalParents $links = new VisibleBiologicalParents(),
        private readonly int $lookupLimit = 1000,
    ) {
    }

    public function isEstablished(Individual $person): bool
    {
        if ($person->tree()->id() !== $this->proband->tree()->id() || $person->xref() === $this->proband->xref()
            || !$person->canShow() || !$this->proband->canShow()
            || !ExtendedFamilySupport::canShowIndividualName($person)
            || !ExtendedFamilySupport::canShowIndividualName($this->proband)) {
            return false;
        }
        return $this->results[$person->xref()] ??= $this->findCommonAncestor($person);
    }

    private function findCommonAncestor(Individual $person): bool
    {
        // Ascend both pedigrees breadth-first, finding close links before expanding distant ancestry.
        $fronts = [[$this->proband->xref() => $this->proband], [$person->xref() => $person]];
        $seen = [[], []];
        $visits = 0;
        $initialLookups = count($this->parents);
        while (($fronts[0] !== [] || $fronts[1] !== []) && $visits < 2048) {
            foreach ([0, 1] as $side) {
                $next = [];
                foreach ($fronts[$side] as $xref => $node) {
                    if (isset($seen[1 - $side][$xref])) {
                        return true;
                    }
                    if (isset($seen[$side][$xref])) {
                        continue;
                    }
                    $seen[$side][$xref] = true;
                    if (++$visits >= 2048 || count($this->parents) - $initialLookups >= 128) {
                        break;
                    }
                    foreach ($this->parentsOf($node) as $parentXref => $parent) {
                        if (!isset($seen[$side][$parentXref])) {
                            $next[$parentXref] = $parent;
                        }
                    }
                }
                $fronts[$side] = $next;
            }
        }
        return false;
    }

    /** @return array<string,Individual> */
    private function parentsOf(Individual $person): array
    {
        $xref = $person->xref();
        if (!isset($this->parents[$xref]) && count($this->parents) < $this->lookupLimit) {
            $this->parents[$xref] = $this->links->parents($person);
        }
        return $this->parents[$xref] ?? [];
    }
}
