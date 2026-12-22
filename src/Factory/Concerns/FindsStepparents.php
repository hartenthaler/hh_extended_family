<?php

// Copyright (C) 2021 Hermann Hartenthaler.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;

/**
 * Strict and relaxed stepparent traversal; never expands arbitrary partner chains.
 *
 * @mixin \Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart
 */
trait FindsStepparents
{
    /**
     * find individuals: stepparents
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findStepparentsIndividuals(Individual $individual): array
    {
        $bioParents = $this->findBioparentsIndividuals($individual);
        $stepparents = $this->findDirectStepparentsIndividuals($individual, $bioParents);

        // In the relaxed/symmetrical concept, include one additional partner
        // level. This models a patchwork family without traversing arbitrary
        // partner chains. The strict concept remains limited to direct
        // partners of the biological parents.
        if ($this->stepParentConcept !== self::STEP_PARENT_CONCEPT_RELAXED) {
            return $stepparents;
        }

        $known = array_fill_keys(array_map(
            static fn (IndividualFamily $entry): string => $entry->getIndividual()->xref(),
            $stepparents
        ), true);

        $directStepparents = $stepparents;
        foreach ($directStepparents as $stepparent) {
            foreach ($this->findPartnersIndividuals($stepparent->getIndividual()) as $partner) {
                $xref = $partner->getIndividual()->xref();
                if (isset($known[$xref]) || $this->isBiologicalParent($partner->getIndividual(), $bioParents)) {
                    continue;
                }

                if ($this->stepParentMatchesConcept($individual, $partner)) {
                    $known[$xref] = true;
                    $stepparents[] = $partner;
                }
            }
        }

        return $stepparents;
    }

    /**
     * Find only the direct partners of the biological parents.
     *
     * @param Individual $individual
     * @param array<int,IndividualFamily>|null $bioParents
     * @return array<int,IndividualFamily>
     */
    protected function findDirectStepparentsIndividuals(Individual $individual, ?array $bioParents = null): array
    {
        $stepparents = [];
        $bioParents ??= $this->findBioparentsIndividuals($individual);
        foreach ($bioParents as $parent) {
            foreach ($this->findPartnersIndividuals($parent->getIndividual()) as $stepparent) {
                if (!$this->isBiologicalParent($stepparent->getIndividual(), $bioParents)
                    && $this->stepParentMatchesConcept($individual, $stepparent)) {
                    $stepparents[] = $stepparent;
                }
            }
        }
        return $stepparents;
    }

    /**
     * @param Individual $individual
     * @param array<int,IndividualFamily> $bioParents
     * @return bool
     */
    private function isBiologicalParent(Individual $individual, array $bioParents): bool
    {
        foreach ($bioParents as $bioParent) {
            if ($individual->xref() === $bioParent->getIndividual()->xref()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether a parent's partner should be treated as a stepparent.
     *
     * The strict concept excludes earlier partner families only if they were
     * clearly ended before the child was born. If chronology is unknown, the
     * existing relaxed result is retained.
     *
     * @param Individual $child
     * @param IndividualFamily $stepparent
     * @return bool
     */
    private function stepParentMatchesConcept(Individual $child, IndividualFamily $stepparent): bool
    {
        if ($this->stepParentConcept === self::STEP_PARENT_CONCEPT_RELAXED) {
            return true;
        }

        return !$this->partnerFamilyEndedBeforeChildBirth($child, $stepparent->getFamily());
    }
}
