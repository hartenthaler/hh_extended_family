<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use Illuminate\Support\Collection;
use Fisharebest\Collection\Collection as ModernCollection;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyConfig;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyFilterResult;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyProband;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartRegistry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\GroupEntry;

/** Read unique members, families and rendered entries from a filtered result. */
final class FamilyRecords
{
    public function __construct(
        private readonly ExtendedFamilyProband $proband,
        private readonly ExtendedFamilyConfig $config,
    ) {
    }

    /**
     * Collect all group entries from one filtered result.
     *
     * @param ExtendedFamilyFilterResult $extendedFamily
     * @return array<int,GroupEntry>
     */
    public function collectGroupEntries(ExtendedFamilyFilterResult $extendedFamily): array
    {
        $entries = [];

        foreach (FamilyPartRegistry::listFamilyParts() as $familyPart) {
            $part = $extendedFamily->efp->$familyPart ?? null;
            if (!is_object($part)) {
                continue;
            }
            foreach ($this->groupEntries($part) as $entry) {
                if ($entry instanceof GroupEntry) {
                    $entries[] = $entry;
                }
            }
        }

        return $entries;
    }

    /**
     * Return exactly the people who count as members of the extended family.
     *
     * @param object $extendedFamily
     * @return array<string,Individual>
     */
    public function extendedFamilyMemberIndividuals(object $extendedFamily): array
    {
        $individuals = [];

        foreach ($this->collectAllIndividuals($extendedFamily) as $individual) {
            $individuals[$individual->xref()] = $individual;
        }

        ksort($individuals);

        return $individuals;
    }

    /** Collect members, including the proband and optionally additional partner-chain people. */
    public function collectAllIndividuals(object $extendedFamily): Collection|ModernCollection
    {
        return $this->collectUniqueRecords($this->individualCandidates($extendedFamily), Individual::class);
    }

    /** Summary notices also apply to displayed association/network people excluded from totals. */
    public function collectDisplayedIndividuals(object $extendedFamily): Collection|ModernCollection
    {
        return $this->collectUniqueRecords($this->individualCandidates($extendedFamily, true), Individual::class);
    }

    /** Collect members' families, optionally including additional partner-chain families. */
    public function collectAllFamilies(object $extendedFamily): Collection|ModernCollection
    {
        return $this->collectUniqueRecords($this->familyCandidates($extendedFamily), Family::class);
    }

    /** Skip summary/associations and apply the partner-chain membership setting in one place. */
    private function memberParts(object $extendedFamily, bool $includeUncounted = false): iterable
    {
        foreach ($extendedFamily->efp as $name => $part) {
            if (!is_object($part) || $name === 'summary'
                || (!$includeUncounted && ($name === 'godparents_witnesses'
                    || ($name === 'partner_chains' && !$this->config->countPartnerChainsToTotal)))) {
                continue;
            }
            yield $name => $part;
        }
    }

    private function individualCandidates(object $extendedFamily, bool $includeUncounted = false): iterable
    {
        yield $this->proband->indi;
        foreach ($this->memberParts($extendedFamily, $includeUncounted) as $name => $part) {
            if ($name === 'partner_chains') {
                yield from $this->iterableValues($part->collectionIndividuals ?? null);
                continue;
            }
            foreach ($this->groupEntries($part) as $entry) {
                yield $entry->individual ?? $entry->associatedIndividual ?? null;
            }
        }
    }

    private function familyCandidates(object $extendedFamily): iterable
    {
        foreach ($this->memberParts($extendedFamily) as $name => $part) {
            if ($name === 'partner_chains') {
                yield from $this->iterableValues($part->collectionFamilies ?? null);
                continue;
            }
            foreach ($this->iterableValues($part->groups ?? null) as $group) {
                foreach ($this->iterableValues($group->entries ?? null) as $entry) {
                    yield $entry->family ?? $entry->referenceFamily ?? null;
                }
                yield $group->family ?? null;
            }
        }
    }

    /** Preserve group and entry order, including for incomplete family parts. */
    private function groupEntries(object $part): iterable
    {
        foreach ($this->iterableValues($part->groups ?? null) as $group) {
            yield from $this->iterableValues($group->entries ?? null);
        }
    }

    /** Treat missing or malformed lists as empty. */
    private function iterableValues(mixed $value): iterable
    {
        return is_iterable($value) ? $value : [];
    }

    /**
     * Ignore incomplete entries and keep the first record for each XREF in encounter order.
     *
     * @param class-string<Individual>|class-string<Family> $recordClass
     */
    private function collectUniqueRecords(iterable $candidates, string $recordClass): Collection|ModernCollection
    {
        $collection = WebtreesCompatibility::collection();
        foreach ($candidates as $record) {
            if ($record instanceof $recordClass) {
                $collection->push($record);
            }
        }
        return $collection->unique(static fn (Individual|Family $record): string => $record->xref())->values();
    }
}
