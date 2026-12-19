<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;

/** Summary information only: never adds people to the calculated membership. */
final class DisprovenParentage
{
    /** @param iterable<Individual> $members
     *  @return list<array{child:Individual,family:Family}>
     */
    public function links(iterable $members): array
    {
        $links = [];
        foreach ($members as $person) {
            if (!$person->canShow()) {
                continue;
            }
            // An included child may have no included parent.
            foreach ($person->childFamilies() as $family) {
                $this->add($person, $family, $links);
            }
            // An included parent may have an excluded child. Deliberately use
            // the core children here, rather than the calculation's filtered list.
            foreach ($person->spouseFamilies() as $family) {
                foreach ($family->children() as $child) {
                    $this->add($child, $family, $links);
                }
            }
        }
        ksort($links);
        return array_values($links);
    }

    /** @param array<string,array{child:Individual,family:Family}> $links */
    private function add(Individual $child, Family $family, array &$links): void
    {
        if ($child->canShow() && $family->canShow() && ChildFamilyLinks::isDisproven($child, $family)) {
            $links[$child->xref() . ':' . $family->xref()] = ['child' => $child, 'family' => $family];
        }
    }
}
