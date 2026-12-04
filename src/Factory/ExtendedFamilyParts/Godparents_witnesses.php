<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationEntryBuilder;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationSeedRecords;

/**
 * Godparents, witnesses, and other people linked to extended-family records.
 */
class Godparents_witnesses extends ExtendedFamilyPart
{
    public const GROUP_LINKED_PERSONS = 'Godparents, witnesses, and other linked persons';

    private ExtendedFamilyPartSet $seedFamilyParts;

    public function __construct(
        Individual $proband,
        string $filterOption,
        int $placeFormat = PlaceAbbreviation::OPTION_FULL_PLACE_NAME,
        string $stepParentConcept = self::STEP_PARENT_CONCEPT_STRICT,
        ?ExtendedFamilyPartSet $seedFamilyParts = null,
        ?PlaceDisplayConfig $placeDisplay = null
    ) {
        $this->seedFamilyParts = $seedFamilyParts ?? new ExtendedFamilyPartSet();

        parent::__construct($proband, $filterOption, $placeFormat, $stepParentConcept, $placeDisplay);
    }

    protected function addEfpMembers(): void
    {
        $group = new FamilyPartGroup(self::GROUP_LINKED_PERSONS);
        $seen = [];

        $builder = new AssociationEntryBuilder();
        $seeds = (new AssociationSeedRecords())->collect($this->getProband(), $this->seedFamilyParts);
        foreach ($seeds as $record) {
            foreach ($builder->entries($record) as $entry) {
                $signature = $this->entrySignature($entry);
                if (!array_key_exists($signature, $seen)) {
                    $group->entries[] = $entry;
                    $seen[$signature] = true;
                }
            }
        }

        if ($group->entries !== []) {
            $this->efpObject->groups[self::GROUP_LINKED_PERSONS] = $group;
        }
    }

    protected function filterAndAddCounters($filterOption): void
    {
        if ($filterOption !== 'all') {
            $this->filterAssociatedEntries(ExtendedFamilySupport::convertfilterOptions($filterOption));
        }

        $this->addCountersAssociatedEntries();
    }

    private function filterAssociatedEntries(array $filterOptions): void
    {
        if (($filterOptions['alive'] === 'all') && ($filterOptions['sex'] === 'all')) {
            return;
        }

        foreach ($this->efpObject->groups as $key => $group) {
            $group->entries = array_filter($group->entries,
                fn ($entry): bool => $this->entryMatchesFilter($entry, $filterOptions));
            if ($group->entries === []) {
                unset($this->efpObject->groups[$key]);
            }
        }
    }

    private function entryMatchesFilter(mixed $entry, array $filterOptions): bool
    {
        if (!$entry instanceof AssociatedPersonEntry || !$entry->associatedIndividual instanceof Individual) {
            return false;
        }
        $individual = $entry->associatedIndividual;
        $aliveMatches = match ($filterOptions['alive']) {
            'only_alive' => !$individual->isDead(),
            'only_dead' => $individual->isDead(),
            default => true,
        };
        return $aliveMatches && ExtendedFamilySupport::sexMatchesFilter($individual->sex(), $filterOptions['sex']);
    }

    private function addCountersAssociatedEntries(): void
    {
        $counts = new FamilyPartCounts();

        foreach ($this->efpObject->groups as $group) {
            foreach ($group->entries as $entry) {
                if (!$entry instanceof AssociatedPersonEntry) {
                    continue;
                }

                if ($entry->associatedIndividual instanceof Individual) {
                    $counts->add(FamilyPartCounts::fromIndividuals([$entry->associatedIndividual]));
                } else {
                    $counts->otherSexCount++;
                    $counts->allCount++;
                }
            }
        }

        $this->setFamilyPartCounts($this->efpObject, $counts);
    }

    private function entrySignature(AssociatedPersonEntry $entry): string
    {
        return implode('|', [
            $entry->associatedIndividual?->xref() ?? $entry->associatedName,
            $entry->role,
            $entry->event,
            $entry->referenceIndividual?->xref() ?? '',
            $entry->referenceFamily?->xref() ?? '',
            $entry->sourceTag,
        ]);
    }
}
