<?php

// Copyright (C) 2021 Hermann Hartenthaler.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FindBranchConfig;

/**
 * Ancestor/cousin branch assembly using the overridable parent-navigation methods.
 *
 * @mixin \Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart
 */
trait BuildsAncestorBranches
{
    /**
     * find individuals: great-grandparents for one branch
     * this function is called via "callFunction"
     *
     * @param Individual $parent
     * @param string $branch ['bio', 'stepbio', 'biosocial', 'step', 'social']
     * @return array<int,IndividualFamily>
     */
    private function findGreat_grandparentsBranchIndividuals(Individual $parent, string $branch): array
    {
        $route = match ($branch) {
            'bio' => ['findBioparentsIndividuals', ['findBioparentsIndividuals']],
            'stepbio' => ['findBioparentsIndividuals', ['findStepparentsIndividuals']],
            'biosocial' => ['findBioparentsIndividuals', ['findSocialparentsIndividuals']],
            'step' => ['findStepparentsIndividuals', ['findBioparentsIndividuals', 'findStepparentsIndividuals']],
            'social' => ['findSocialparentsIndividuals', ['findParentsIndividuals']],
            default => null,
        };
        if ($route === null) {
            return [];
        }

        [$findGrandparents, $parentFinders] = $route;
        $greatGrandparents = [];
        foreach ($this->$findGrandparents($parent) as $grandparent) {
            array_push($greatGrandparents, ...$this->parentsAlongBranch($grandparent, $parentFinders));
        }

        return $greatGrandparents;
    }

    /**
     * @param list<string> $parentFinders
     * @return array<int,IndividualFamily>
     */
    private function parentsAlongBranch(IndividualFamily $grandparent, array $parentFinders): array
    {
        $ancestors = [];
        foreach ($parentFinders as $findParents) {
            foreach ($this->$findParents($grandparent->getIndividual()) as $ancestor) {
                $ancestor->setReferencePerson(1, $grandparent->getIndividual());
                $ancestors[] = $ancestor;
            }
        }

        return $ancestors;
    }

    /**
     * find individuals: grandparents for one branch
     * this function is called via "callFunction"
     *
     * @param Individual $parent
     * @param string $branch ['bio', 'step']
     * @return array<int,IndividualFamily>
     */
    private function findGrandparentsBranchIndividuals(Individual $parent, string $branch): array
    {
        return match ($branch) {
            'bio' => $this->findBioparentsIndividuals($parent),
            'social' => $this->findSocialparentsIndividuals($parent),
            'step' => $this->findStepparentsIndividuals($parent),
            default => [],
        };
    }

    /**
     * find individuals: full or half cousins based on father or mother (in first family)
     * this function is called via "callFunction"
     *
     * @param Individual $parent
     * @param string $branch ['full', 'half']
     * @return array<int,IndividualFamily>
     */
    private function findCousinsBranchIndividuals(Individual $parent, string $branch): array
    {
        $siblings = $branch === 'full'
            ? $this->findFullsiblingsIndividuals($parent)
            : $this->findHalfsiblingsIndividuals($parent);
        $cousins = [];
        foreach ($siblings as $sibling) {
            foreach ($sibling->getIndividual()->spouseFamilies() as $family) {
                foreach ($this->childrenInFamily($family) as $cousin) {
                    $cousins[] = new IndividualFamily($cousin, $sibling->getFamily());
                }
            }
        }

        return $cousins;
    }

    /**
     * add great-grandparents in three branches ['bio', 'stepbio', 'step'] or
     * add grandparents in both branches ['bio','step'] or
     * add cousins in both branches ['full','half']
     *
     * @param FindBranchConfig $config configuration parameters
     */
    protected function addFamilyBranches(FindBranchConfig $config)
    {
        foreach ($config->getBranches() as $branch) {
            foreach ($this->findBioparentsIndividuals($this->getProband()) as $parent) {
                $members = $this->callFunction(
                    'find' . ucfirst($config->getCallFamilyPart()) . 'BranchIndividuals',
                    $parent->getIndividual(),
                    $branch
                );
                foreach ($members as $obj) {
                    $this->addIndividualToFamily($obj, $config->familyPartForSex($branch, $parent->getIndividual()->sex()));
                }
            }
        }
    }

    /**
     * call functions to get a branch of an extended family part
     *
     * @param string $name                  method for great_grandparents, grandparents or cousins
     * @param Individual $individual        Individual
     * @param string $branch                e.g. ['bio', 'step', 'full', half']
     * @return array<int,IndividualFamily>
     */
    private function callFunction(string $name, Individual $individual, string $branch): array
    {
        return $this->$name($individual, $branch);
    }
}
