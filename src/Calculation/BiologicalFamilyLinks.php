<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;

/** Navigate documented biological parent and child assignments. */
final class BiologicalFamilyLinks
{
    /**
     * @param Individual $individual
     * @return array<string,Individual>
     */
    public function biologicalParents(Individual $individual): array
    {
        $parents = [];

        foreach ($individual->childFamilies() as $family) {
            if (!$this->isBiologicalChildInFamily($individual, $family)) {
                continue;
            }

            foreach ($family->spouses() as $parent) {
                $parents[$parent->xref()] = $parent;
            }
        }

        return $parents;
    }

    /**
     * @param Individual $individual
     * @return array<string,Individual>
     */
    public function biologicalChildren(Individual $individual): array
    {
        $children = [];

        foreach ($individual->spouseFamilies() as $family) {
            foreach ($family->children() as $child) {
                if ($this->isBiologicalChildInFamily($child, $family)) {
                    $children[$child->xref()] = $child;
                }
            }
        }

        return $children;
    }

    /**
     * Is this individual a biological child in this family?
     *
     * @param Individual $individual
     * @param Family $family
     * @return bool
     */
    private function isBiologicalChildInFamily(Individual $individual, Family $family): bool
    {
        return ChildFamilyLinks::pedigreeType($individual, $family) === PedigreeLinkageType::VALUE_BIRTH;
    }

    /**
     * First family in which the individual is linked as biological child.
     *
     * @param Individual $individual
     * @return Family|null
     */
    public function biologicalChildFamily(Individual $individual): ?Family
    {
        foreach ($individual->childFamilies() as $family) {
            if ($this->isBiologicalChildInFamily($individual, $family)) {
                return $family;
            }
        }

        return null;
    }
}
