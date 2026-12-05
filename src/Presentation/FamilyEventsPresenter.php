<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;

/** Select family events through webtrees visibility and ordering rules. */
final class FamilyEventsPresenter
{
    /** Translate religious marriage types also used on generic family events. */
    public function eventLabel(Fact $event): string
    {
        $type = $event->attribute('TYPE');
        if ($event->tag() === 'FAM:MARR' && $type === '') {
            $type = $event->value();
        }
        if (in_array($event->tag(), ['FAM:MARR', 'FAM:EVEN'], true)) {
            $marriageType = Registry::elementFactory()->make('FAM:MARR:TYPE');
            if ($marriageType->canonical($type) === 'RELIGIOUS') {
                return $marriageType->value($type, $event->record()->tree());
            }
        }
        return $event->label();
    }

    /** @return array<int,Fact> */
    public function events(Family $family): array
    {
        if (!$family->canShow()) {
            return [];
        }
        $events = [];
        foreach ($family->facts([], true) as $fact) {
            if ($this->isEvent($fact)) {
                $events[] = $fact;
            }
        }
        return $events;
    }

    /** @return array<int,Individual> */
    public function children(Family $family): array
    {
        if (!$family->canShow()) {
            return [];
        }
        $children = [];
        // Core children() applies CHIL-link and name/relationship visibility preferences.
        foreach ($family->children() as $child) {
            $children[$child->xref()] = $child;
        }
        return array_values($children);
    }

    /** @return array{label:string,date:string} */
    public function childDate(Individual $child, bool $useBaptismFallback = false, string $baptismPriority = 'CHR'): array
    {
        if ($child->canShow()) {
            $baptisms = $baptismPriority === 'BAPM' ? ['BAPM', 'CHR'] : ['CHR', 'BAPM'];
            foreach ($useBaptismFallback ? ['BIRT', ...$baptisms] : ['BIRT'] as $tag) {
                foreach ($child->facts([$tag]) as $fact) {
                    if ($fact->date()->isOK()) {
                        return ['label' => $fact->label(), 'date' => $fact->date()->display()];
                    }
                }
            }
        }
        return ['label' => '', 'date' => '—'];
    }

    private function isEvent(Fact $fact): bool
    {
        // CHAN has a date but describes record maintenance, not a family event.
        if ($fact->tag() === 'FAM:CHAN') {
            return false;
        }
        $subtags = Registry::elementFactory()->make($fact->tag())->subtags();
        // Element definitions also cover registered custom events without date/place details.
        return isset($subtags['DATE']) || isset($subtags['PLAC'])
            || $fact->attribute('DATE') !== '' || $fact->attribute('PLAC') !== '';
    }
}
