<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildParentage;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

/** Positive ancestry evidence, using only links available to the current viewer. */
final class VisibleBiologicalParents
{
    /** @return array<string,Individual> */
    public function parents(Individual $child): array
    {
        if (!$child->canShow() || !ExtendedFamilySupport::canShowIndividualName($child)) {
            return [];
        }
        // Check permissions without reading protected parentage statements as evidence.
        foreach ($child->facts(['FAMC', 'ADOP'], false, WebtreesCompatibility::hiddenAccessLevel()) as $fact) {
            if (!$fact->canShow()) {
                return [];
            }
        }
        $parents = [];
        foreach ($child->facts(['FAMC']) as $link) {
            $family = $link->target();
            if (!$family instanceof Family || !$family->canShow()) {
                continue;
            }
            foreach ($family->facts(['CHIL']) as $childLink) {
                if (trim($childLink->value(), '@') !== $child->xref()
                    || (new ChildParentage($child, $family, $childLink))->resolve() !== 'birth') {
                    continue;
                }
                foreach ($family->facts(['HUSB', 'WIFE']) as $parentLink) {
                    $parent = $parentLink->target();
                    if ($parent instanceof Individual && $parent->xref() !== $child->xref()
                        && $parent->canShow() && ExtendedFamilySupport::canShowIndividualName($parent)) {
                        $parents[$parent->xref()] = $parent;
                    }
                }
            }
        }
        return $parents;
    }
}
