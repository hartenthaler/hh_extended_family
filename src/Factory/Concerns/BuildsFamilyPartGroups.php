<?php

// Copyright (C) 2021 Hermann Hartenthaler.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonEvents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyPart;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyPartCounts;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyPartGroup;
use Hartenthaler\Webtrees\Module\ExtendedFamily\GroupEntry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;

/**
 * Group entries, privacy-aware placeholders, filters and per-group member counts.
 *
 * @mixin \Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart
 */
trait BuildsFamilyPartGroups
{
    /**
     * add an individual and the corresponding family to the extended family part
     * if it is not already member of this extended family part.
     * this function is overloaded by a special version for: parents_in_law, partners and partner_chains
     *
     * @param IndividualFamily $indifam
     * @param string $groupName
     */
    protected function addIndividualToFamily(IndividualFamily $indifam, string $groupName)
    {
        if ($this->isIndividualAlreadyMember($indifam)) {
                    return;
        }
        if (!isset($indifam->getReferencePersons()[1])) {
            $indifam->setReferencePerson(1, $this->getProband());
        }
        if (array_key_exists($groupName, $this->efpObject->groups)) {
            $this->addIndividualToGroup($indifam, $groupName);                  // add individual to existing group
        } else {
            $this->addIndividualToNewGroup($indifam, $groupName);               // add individual to new group
        }
    }

    /**
     * check if individual is already a member of any group of this extended family part
     *
     * @param IndividualFamily $indifam
     * @return bool
     */
    public function isIndividualAlreadyMember(IndividualFamily $indifam): bool
    {
        foreach ($this->efpObject->groups as $groupObj) {
            foreach ($groupObj->entries as $entry) {
                if ($entry->individual->xref() == $indifam->getIndividual()->xref()
                    && $entry->family?->xref() === $indifam->getFamily()?->xref()) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Generate prepared birth/death summaries for display in event boxes.
     *
     * @param Individual $individual
     * @return string
     */
    protected function vitalEventsSummary(Individual $individual): string
    {
        $summary = '';
        foreach (['BIRT', 'DEAT'] as $tag) {
            $event = $individual->facts([$tag])->first();
            if ($event instanceof Fact) {
                $summary .= PersonEvents::eventSummary($event, $this->placeDisplay);
            }
        }
        return $summary;
    }

    /**
     * add an individual to an already existing group as part of an extended family part
     *
     * @param IndividualFamily $indifam
     * @param string $groupName
     */
    private function addIndividualToGroup(IndividualFamily $indifam, string $groupName)
    {
        $this->addEntryToGroup(
            $this->efpObject->groups[$groupName],
            new GroupEntry(
                $indifam->getIndividual(),
                $indifam->getFamily(),
                ExtendedFamilySupport::findFamilyStatus($indifam->getFamily()),
                $indifam->getReferencePersons(),
                $this->labelsForIndividual($indifam, $groupName),
                $this->vitalEventsSummary($indifam->getIndividual())
            )
        );
    }

    /**
     * Add one entry to a group.
     *
     * @param FamilyPartGroup $group
     * @param GroupEntry $entry
     * @return void
     */
    protected function addEntryToGroup(FamilyPartGroup $group, GroupEntry $entry): void
    {
        foreach ($group->entries as $key => $existing) {
            if ($existing->individual->xref() !== $entry->individual->xref()) {
                continue;
            }
            // webtrees may allow a private relationship placeholder. Preserve
            // that person, but never multiply placeholders for hidden FAMs.
            if ($entry->family !== null && !$entry->family->canShow()) {
                return;
            }
            if ($existing->family !== null && !$existing->family->canShow()) {
                $group->entries[$key] = $entry;
                return;
            }
        }
        $group->addEntry($entry);
    }

    /**
     * add an individual to a new group as part of an extended family part
     *
     * @param IndividualFamily $indifam
     * @param string $groupName
     */
    private function addIndividualToNewGroup(IndividualFamily $indifam, string $groupName)
    {
        $newObj = new FamilyPart(
            $groupName,
            $indifam->getIndividual(),
            $this->labelsForIndividual($indifam, $groupName),
            $indifam->getFamily(),
            ExtendedFamilySupport::findFamilyStatus($indifam->getFamily()),
            $indifam->getReferencePersons(),
            $this->vitalEventsSummary($indifam->getIndividual())
        );
        $this->efpObject->groups[$groupName] = $newObj->getFamilyPart();
    }

    /** @return array<int,string> */
    protected function labelsForIndividual(IndividualFamily $indifam, string $groupName): array
    {
        return PersonLabels::generateChildLabels($indifam->getIndividual(), $indifam->getFamily());
    }

    /**
     * filter individuals and count them per family or per group and per sex
     *
     * @param string $filterOption
     */
    protected function filterAndAddCountersToFamilyPartObject(string $filterOption)
    {
        if ($filterOption !== 'all') {
            $this->filter(ExtendedFamilySupport::convertfilterOptions($filterOption));
        }
        $this->addCountersToFamilyPartObject();
    }

    /**
     * filter individuals in extended family part
     *
     * @param array<string,string> $filterOptions (all|only_M|only_F|only_U, all|only_alive|only_dead]
     */
    protected function filter(array $filterOptions)
    {
        foreach ($this->efpObject->groups as $key => $group) {
            if ($filterOptions['alive'] !== 'all' || $filterOptions['sex'] !== 'all') {
                $group->entries = array_filter(
                    $group->entries,
                    fn (GroupEntry $entry): bool => $this->entryMatchesFilter($entry, $filterOptions)
                );
            }
            if ($group->entries === []) {
                unset($this->efpObject->groups[$key]);
            }
        }
    }

    /** @param array<string,string> $filterOptions */
    private function entryMatchesFilter(GroupEntry $entry, array $filterOptions): bool
    {
        $matchesLifeStatus = match ($filterOptions['alive']) {
            'only_alive' => !$entry->individual->isDead(),
            'only_dead' => $entry->individual->isDead(),
            default => true,
        };

        return $matchesLifeStatus
            && ExtendedFamilySupport::sexMatchesFilter($entry->individual->sex(), $filterOptions['sex']);
    }

    /**
     * count individuals per family or per group and add them to this extended family part object
     */
    protected function addCountersToFamilyPartObject()
    {
        $counts = new FamilyPartCounts();
        foreach ($this->efpObject->groups as $group) {
            $counts->add($this->countMaleFemale($this->individualsFromEntries($group->entries)));
        }
        $this->setFamilyPartCounts($this->efpObject, $counts);
    }

    /**
     * count male and female individuals
     *
     * @param array<int,Individual> $indilist
     * @return FamilyPartCounts
     */
    protected function countMaleFemale(array $indilist): FamilyPartCounts
    {
        return FamilyPartCounts::fromIndividuals($indilist);
    }

    protected function setFamilyPartCounts(object $familyPart, FamilyPartCounts $counts): void
    {
        $familyPart->counts = $counts;
    }

    /**
     * @param array<int,GroupEntry> $entries
     * @return array<int,Individual>
     */
    protected function individualsFromEntries(array $entries): array
    {
        $individuals = [];
        foreach ($entries as $entry) {
            $individuals[$entry->individual->xref()] = $entry->individual;
        }
        return array_values($individuals);
    }
}
