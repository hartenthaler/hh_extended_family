<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Individual;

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
        $fact = $individual->facts(['FAMC'])->first(static fn (Fact $fact): bool => $fact->value() === '@' .
            $family->xref() . '@');

        if ($fact instanceof Fact) {
            return ($fact->attribute('PEDI') ?: PedigreeLinkageType::VALUE_BIRTH) === PedigreeLinkageType::VALUE_BIRTH;
        }

        return true;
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
