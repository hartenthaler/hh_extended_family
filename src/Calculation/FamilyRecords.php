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
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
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

        foreach (ExtendedFamilySupport::listFamilyParts() as $familyPart) {
            if (!isset($extendedFamily->efp->$familyPart->groups) ||
                !is_iterable($extendedFamily->efp->$familyPart->groups)) {
                continue;
            }

            foreach ($extendedFamily->efp->$familyPart->groups as $group) {
                foreach ($group->entries ?? [] as $entry) {
                    if ($entry instanceof GroupEntry) {
                        $entries[] = $entry;
                    }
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
            if ($individual instanceof Individual) {
                $individuals[$individual->xref()] = $individual;
            }
        }

        ksort($individuals);

        return $individuals;
    }

    /**
     * collect all members of the extended family (individuals)
     * including the proband, maybe excluding the additional members of the partner chains
     *
     * @param object $extendedFamily
     * @return Collection
     */
    public function collectAllIndividuals(object $extendedFamily): Collection|ModernCollection
    {
        $collection = WebtreesCompatibility::collection();
        $this->addIndividualToCollection($collection, $this->proband->indi);

        foreach ($extendedFamily->efp as $propName => $propValue) {
            if ($propName === 'summary') {
                continue;
            }

            if ($propName === 'godparents_witnesses') {
                continue;
            }

            if ($propName === 'partner_chains') {
                if ($this->config->countPartnerChainsToTotal && isset($propValue->collectionIndividuals) &&
                    is_iterable($propValue->collectionIndividuals)) {
                    foreach ($propValue->collectionIndividuals as $individual) {
                        $this->addIndividualToCollection($collection, $individual);
                    }
                }
                continue;
            }

            if (!isset($propValue->groups) || !is_iterable($propValue->groups)) {
                continue;
            }

            foreach ($propValue->groups as $group) {
                if (!isset($group->entries) || !is_iterable($group->entries)) {
                    continue;
                }

                foreach ($group->entries as $entry) {
                    $individual = $entry->individual ?? $entry->associatedIndividual ?? null;
                    $this->addIndividualToCollection($collection, $individual);
                }
            }
        }

        return $collection->unique(function ($item) {
            return $item->xref();
        })->values();
    }

    /**
     * collect all families of the extended family,
     * maybe excluding the additional families of the partner chains
     *
     * @param object $extendedFamily
     * @return Collection
     */
    public function collectAllFamilies(object $extendedFamily): Collection|ModernCollection
    {
        $collection = WebtreesCompatibility::collection();
        foreach ($extendedFamily->efp as $propName => $propValue) {
            if ($propName === 'summary') {
                continue;
            }

            if ($propName === 'godparents_witnesses') {
                continue;
            }

            if ($propName === 'partner_chains') {
                if ($this->config->countPartnerChainsToTotal && isset($propValue->collectionFamilies) &&
                    is_iterable($propValue->collectionFamilies)) {
                    foreach ($propValue->collectionFamilies as $family) {
                        $this->addFamilyToCollection($collection, $family);
                    }
                }
                continue;
            }

            if (!isset($propValue->groups) || !is_iterable($propValue->groups)) {
                continue;
            }

            foreach ($propValue->groups as $group) {
                if (isset($group->entries) && is_iterable($group->entries)) {
                    foreach ($group->entries as $entry) {
                        $family = $entry->family ?? $entry->referenceFamily ?? null;
                        $this->addFamilyToCollection($collection, $family);
                    }
                }

                if (isset($group->family)) {
                    $this->addFamilyToCollection($collection, $group->family);
                }
            }
        }

        return $collection->unique(function ($item) {
            return $item->xref();
        })->values();
    }

    /**
     * Add an individual to a collection, ignoring incomplete family-part entries.
     *
     * @param Collection|ModernCollection $collection
     * @param mixed $individual
     * @return void
     */
    private function addIndividualToCollection(Collection|ModernCollection $collection, $individual): void
    {
        if ($individual instanceof Individual) {
            $collection->push($individual);
        }
    }

    /**
     * Add a family to a collection, ignoring incomplete family-part entries.
     *
     * @param Collection|ModernCollection $collection
     * @param mixed $family
     * @return void
     */
    private function addFamilyToCollection(Collection|ModernCollection $collection, $family): void
    {
        if ($family instanceof Family) {
            $collection->push($family);
        }
    }
}
