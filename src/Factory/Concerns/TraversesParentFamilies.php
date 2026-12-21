<?php

// Copyright (C) 2021 Hermann Hartenthaler.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns;

use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;

/**
 * Parent/partner navigation through the existing visible child-family links.
 *
 * @mixin \Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart
 */
trait TraversesParentFamilies
{
    /**
     * find individuals: biological parents
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findBioparentsIndividuals(Individual $individual): array
    {
        return $this->findParentsIndividualsByPedigreeTypes($individual, [PedigreeLinkageType::VALUE_BIRTH, '']);
    }

    /**
     * find individuals: social parents (adoptive, foster, or rada parents)
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findSocialparentsIndividuals(Individual $individual): array
    {
        return $this->findParentsIndividualsByPedigreeTypes($individual, [
            PedigreeLinkageType::VALUE_ADOPTED,
            PedigreeLinkageType::VALUE_FOSTER,
            PedigreeLinkageType::VALUE_RADA,
        ]);
    }

    /** Direct religious assignments only; excluded from the general parent-navigation helper.
     *  @return array<int,IndividualFamily>
     */
    protected function findSealingparentsIndividuals(Individual $individual): array
    {
        return $this->findParentsIndividualsByPedigreeTypes($individual, [PedigreeLinkageType::VALUE_SEALING]);
    }

    /**
     * find individuals: biological and social parents
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findParentsIndividuals(Individual $individual): array
    {
        return array_merge(
            $this->findBioparentsIndividuals($individual),
            $this->findSocialparentsIndividuals($individual)
        );
    }

    /**
     * find parent individuals for child-family links with selected PEDI values
     *
     * @param Individual $individual
     * @param array<int,string> $pedigreeTypes
     * @return array<int,IndividualFamily>
     */
    private function findParentsIndividualsByPedigreeTypes(Individual $individual, array $pedigreeTypes): array
    {
        $parents = [];
        foreach ($individual->childFamilies() as $family) {
            if (!in_array($this->childFamilyPedigreeType($individual, $family), $pedigreeTypes, true)) {
                continue;
            }
            foreach ($family->spouses() as $parent) {
                $parents[] = new IndividualFamily($parent, $family);
            }
        }
        return $parents;
    }

    /**
     * Get normalized PEDI; absent visible PEDI means birth, visible DISPROVEN means null.
     *
     * @param Individual $individual
     * @param Family $family
     * @return string|null
     */
    protected function childFamilyPedigreeType(Individual $individual, Family $family): ?string
    {
        return ChildFamilyLinks::pedigreeType($individual, $family);
    }

    /** @return iterable<Individual> */
    protected function childrenInFamily(Family $family, bool $includeSealing = false): iterable
    {
        return ChildFamilyLinks::children($family, $includeSealing);
    }

    /**
     * Is this a biological child-family link?
     *
     * @param Individual $individual
     * @param Family $family
     * @return bool
     */
    protected function isBiologicalChildInFamily(Individual $individual, Family $family): bool
    {
        return $this->childFamilyPedigreeType($individual, $family) === PedigreeLinkageType::VALUE_BIRTH;
    }

    /**
     * Is this a social child-family link (adopted, foster, or rada)?
     *
     * @param Individual $individual
     * @param Family $family
     * @return bool
     */
    protected function isSocialChildInFamily(Individual $individual, Family $family): bool
    {
        return in_array($this->childFamilyPedigreeType($individual, $family), [
            PedigreeLinkageType::VALUE_ADOPTED,
            PedigreeLinkageType::VALUE_FOSTER,
            PedigreeLinkageType::VALUE_RADA,
        ], true);
    }

    /**
     * find individuals: partners
     *
     * @param Individual $individual
     * @return array<int,IndividualFamily>
     */
    protected function findPartnersIndividuals(Individual $individual): array
    {
        $partners = [];
        foreach ($individual->spouseFamilies() as $family) {
            foreach ($family->spouses() as $spouse) {
                if ($spouse->xref() !== $individual->xref()) {
                    $partners[] = new IndividualFamily($spouse, $family);
                }
            }
        }
        return $partners;
    }
}
