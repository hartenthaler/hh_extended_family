<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Associations;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPartSet;

/** Collect association origins without expanding families beyond the displayed people. */
final class AssociationSeedRecords
{
    /** @return array<int,Individual|Family> */
    public function collect(Individual $proband, ExtendedFamilyPartSet $parts): array
    {
        $individuals = [$proband->xref() => $proband];
        $candidateFamilies = [];
        foreach ($this->candidates($parts) as $record) {
            if ($record instanceof Individual) {
                $individuals[$record->xref()] = $record;
            } elseif ($record instanceof Family) {
                $candidateFamilies[$record->xref()] = $record;
            }
        }
        $families = array_filter($candidateFamilies,
            fn (Family $family): bool => $this->familyHasSeedSpouse($family, $individuals));
        return [...array_values($individuals), ...array_values($families)];
    }

    private function candidates(ExtendedFamilyPartSet $parts): iterable
    {
        foreach ($parts as $name => $part) {
            if ($name !== 'summary') {
                yield from $this->partRecords($part, $name === 'partner_chains');
            }
        }
    }

    private function partRecords(object $part, bool $partnerChains): iterable
    {
        if ($partnerChains) {
            yield from $this->recordsOfType($part->collectionIndividuals ?? [], Individual::class);
            yield from $this->recordsOfType($part->collectionFamilies ?? [], Family::class);
            return;
        }
        foreach ($part->groups ?? [] as $group) {
            yield from $this->recordsOfType([$group->family ?? null], Family::class);
            foreach ($group->entries ?? [] as $entry) {
                yield from $this->recordsOfType([$entry->individual ?? null], Individual::class);
                yield from $this->recordsOfType([$entry->family ?? null], Family::class);
            }
        }
    }

    /** @param class-string<Individual>|class-string<Family> $recordClass */
    private function recordsOfType(iterable $records, string $recordClass): iterable
    {
        foreach ($records as $record) {
            if ($record instanceof $recordClass) {
                yield $record;
            }
        }
    }

    /** @param array<string,Individual> $individuals */
    private function familyHasSeedSpouse(Family $family, array $individuals): bool
    {
        foreach ($family->spouses() as $spouse) {
            if ($spouse instanceof Individual && array_key_exists($spouse->xref(), $individuals)) {
                return true;
            }
        }

        return false;
    }
}
