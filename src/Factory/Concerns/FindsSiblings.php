<?php

// Copyright (C) 2021 Hermann Hartenthaler.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;

/**
 * Full/half sibling navigation, retaining the original reference family and discovery order.
 *
 * @mixin \Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart
 */
trait FindsSiblings
{
    /**
     * find individuals: fullsiblings
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findFullsiblingsIndividuals(Individual $individual): array
    {
        $siblings = [];
        foreach ($individual->childFamilies() as $family) {
            if (!$this->isBiologicalChildInFamily($individual, $family)) {
                continue;
            }
            foreach ($this->otherBiologicalChildren($family, $individual) as $sibling) {
                $siblings[] = new IndividualFamily($sibling, $family);
            }
        }
        return $siblings;
    }

    /**
     * find individuals: halfsiblings
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findHalfsiblingsIndividuals(Individual $individual): array
    {
        $siblings = [];
        foreach ($individual->childFamilies() as $childFamily) {
            if (!$this->isBiologicalChildInFamily($individual, $childFamily)) {
                continue;
            }
            foreach ($childFamily->spouses() as $parent) {
                array_push($siblings, ...$this->siblingsInOtherFamilies($parent, $childFamily, $individual));
            }
        }
        return $siblings;
    }

    /** @return array<int,IndividualFamily> */
    private function siblingsInOtherFamilies(Individual $parent, Family $origin, Individual $individual): array
    {
        $siblings = [];
        foreach ($parent->spouseFamilies() as $family) {
            if ($family->xref() === $origin->xref()) {
                continue;
            }
            foreach ($this->otherBiologicalChildren($family, $individual) as $sibling) {
                $siblings[] = new IndividualFamily($sibling, $origin);
            }
        }

        return $siblings;
    }

    /** @return iterable<Individual> */
    private function otherBiologicalChildren(Family $family, Individual $individual): iterable
    {
        foreach ($this->childrenInFamily($family) as $child) {
            if ($child->xref() !== $individual->xref() && $this->isBiologicalChildInFamily($child, $family)) {
                yield $child;
            }
        }
    }
}
