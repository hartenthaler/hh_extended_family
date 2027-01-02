<?php
/*
 * webtrees - extended family part
 *
 * Copyright (C) 2026 Hermann Hartenthaler. All rights reserved.
 *
 * webtrees: online genealogy / web based family history software
 * Copyright (C) 2026 webtrees development team.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; If not, see <https://www.gnu.org/licenses/>.
 */

namespace Hartenthaler\Webtrees\Module\ExtendedFamily;

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\CalculationFactory;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\BiologicalFamilyLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\BloodRelationships;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\RelationshipCoefficients;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRecords;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\SosaLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\SummaryBuilder;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Dna\DnaSupport;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Services\ClippingsCartWriter;
use Illuminate\Support\Collection;
use Fisharebest\Collection\Collection as ModernCollection;

/** Assemble filtered family parts and coordinate their calculations. */
class ExtendedFamily
{
    // ------------ definition of data structures (they have to be public so that they can be accessed in tab.phtml)
    
    /**
     * @var ExtendedFamilyConfig $config runtime configuration for this extended family
     */
    public ExtendedFamilyConfig $config;
    
    /**
     * @var ExtendedFamilyProband $proband
     */
    public ExtendedFamilyProband $proband;

    /** Calculation services shared by the filtered results. */
    private FamilyRecords $familyRecords;
    private SosaLabels $sosaLabels;
    private SummaryBuilder $summaryBuilder;
    public ?BloodRelationships $bloodRelationships = null;
    public ?DnaSupport $dnaSupport = null;
    public ?RelationshipCoefficients $relationshipCoefficients = null;
        
    /**
     * @var $filters                                        array<string,ExtendedFamilyFilterResult> (index is
     * filterOption)
     *         ->efp                                        ExtendedFamilyPartSet
     *              ->summary                               ExtendedFamilySummary
     *                       ->allCount                     int sum of the members of all family parts without proband
     *                       ->allCountUnique               int unique members of all family parts including proband
     *                                                      allCountUnique depends on countPartnerChainsToTotal
     *                       ->summaryMessageEmptyBlocks    array<int,string>
     *              ... specific data structures for each extended family part
     */
    public array $filters;
    
    // ------------ definition of methods

    /**
     * Extended Family constructor
     *
     * @param Individual $proband the proband for whom the extended family members are searched
     * @param ExtendedFamilyConfig $config configuration parameters for this extended family
     */
    public function __construct(Individual $proband, ExtendedFamilyConfig $config)
    {
        $this->constructConfig($config);
        $this->constructProband($proband);
        $this->constructCalculators();
        $this->constructFiltersExtendedFamilyParts();
        if ($this->config->showRelationshipCoefficients && $this->config->relationshipCoefficientDisplay !== 'never') {
            $displayed = [];
            foreach ($this->filters as $filter) {
                foreach ($this->familyRecords->collectDisplayedIndividuals($filter) as $person) {
                    $displayed[$person->xref()] = $person;
                }
            }
            $this->relationshipCoefficients = new RelationshipCoefficients($proband, $displayed);
        }
    }

    /**
     * construct object containing configuration information based on module parameters
     *
     * @param ExtendedFamilyConfig $config configuration parameters
     */
    protected function constructConfig(ExtendedFamilyConfig $config)
    {
        $this->config = $config;
    }
    
    /**
     * construct object containing information related to the proband
     *
     * @param Individual $proband
     */
    protected function constructProband(Individual $proband)
    {
        $this->proband = new ExtendedFamilyProband(
            $proband,
            ProbandName::findNiceName($proband, $this->config->showShortName),
            PersonLabels::generateIndividualLabels($proband),
            $this->config->showSosaNumbers ? [PersonLabels::generateSosaLabel([1])] : []
        );
    }

    /** Assemble the services after constructing the proband context. */
    private function constructCalculators(): void
    {
        if ($this->config->showBloodRelationships) {
            $this->bloodRelationships = new BloodRelationships($this->proband->indi);
        }
        if ($this->config->showDnaSupport && DnaSupport::permitted($this->proband->indi)) {
            $this->dnaSupport = new DnaSupport($this->proband->indi);
        }
        $this->familyRecords = new FamilyRecords($this->proband, $this->config);
        $this->sosaLabels = new SosaLabels(
            $this->proband,
            $this->config,
            new BiologicalFamilyLinks(),
            $this->familyRecords,
        );
        $this->summaryBuilder = CalculationFactory::summary($this->proband, $this->familyRecords);
    }

    private function constructFiltersExtendedFamilyParts(): void
    {
        $this->filters = [];
        foreach ($this->config->filterOptions as $filterOption) {
            $this->filters[$filterOption] = $this->buildFilteredFamily($filterOption);
        }
    }

    private function buildFilteredFamily(string $filterOption): ExtendedFamilyFilterResult
    {
        $result = new ExtendedFamilyFilterResult();
        $familyParts = $this->buildFamilyPartsForFilter($filterOption);
        foreach ($this->config->shownFamilyParts as $name => $settings) {
            if (!isset($familyParts[$name])) {
                continue;
            }
            $result->efp->$name = $familyParts[$name];
            if ($name !== 'godparents_witnesses') {
                $result->efp->summary->allCount += $familyParts[$name]->counts->allCount;
            }
        }
        $this->sosaLabels->addSosaLabels($result);
        $this->summaryBuilder->addSummaryData($result);
        return $result;
    }

    /**
     * Build enabled family parts for one filter.
     *
     * The associated-person family part depends on the other currently enabled
     * family parts. It is therefore calculated after the normal family parts
     * but inserted later in the configured display order.
     *
     * @param string $filterOption
     * @return array<string,object>
     */
    private function buildFamilyPartsForFilter(string $filterOption): array
    {
        $familyParts = [];
        $seedFamilyParts = new ExtendedFamilyPartSet();

        foreach ($this->config->shownFamilyParts as $efp => $element) {
            if (!$element->enabled || $efp === 'godparents_witnesses') {
                continue;
            }

            $efpO = ExtendedFamilyPartFactory::create(ucfirst($efp), $this->proband->indi, $filterOption,
                $this->config->placeFormat, $this->config->stepParentConcept, $this->config->placeDisplay);
            $familyParts[$efp] = $efpO->getEfpObject();
            $seedFamilyParts->$efp = $familyParts[$efp];
        }

        if ($this->config->shownFamilyParts['godparents_witnesses']->enabled ?? false) {
            $efpO = new Godparents_witnesses($this->proband->indi, $filterOption, $this->config->placeFormat,
                $this->config->stepParentConcept, $seedFamilyParts, $this->config->placeDisplay);
            $familyParts['godparents_witnesses'] = $efpO->getEfpObject();
        }

        return $familyParts;
    }

    public function collectAllIndividuals(object $extendedFamily): Collection|ModernCollection
    {
        return $this->familyRecords->collectAllIndividuals($extendedFamily);
    }

    /** Includes displayed association and partner-network people even when excluded from summary totals. */
    public function displaysIndividual(string $xref): bool
    {
        foreach ($this->filters as $filter) {
            foreach ($filter->efp as $part) {
                foreach ($part->collectionIndividuals ?? [] as $individual) {
                    if ($individual->xref() === $xref) {
                        return true;
                    }
                }
                foreach ($part->groups ?? [] as $group) {
                    foreach ($group->entries ?? [] as $entry) {
                        $individual = $entry->individual ?? $entry->associatedIndividual ?? null;
                        if ($individual instanceof Individual && $individual->xref() === $xref) {
                            return true;
                        }
                    }
                }
            }
        }
        return false;
    }

    public function collectAllFamilies(object $extendedFamily): Collection|ModernCollection
    {
        return $this->familyRecords->collectAllFamilies($extendedFamily);
    }

    /**
     * add all members of the extended family (individuals and their families) to the webtrees clippings cart
     *
     * @param Collection|ModernCollection $individuals
     * @param Collection|ModernCollection|null $families
     */
    public function addExtendedFamilyToClippingsCart(Collection|ModernCollection $individuals,
        Collection|ModernCollection|null $families = null): void
    {
        $cart_writer = new ClippingsCartWriter();

        foreach ($individuals as $item) {
            if ($item instanceof Individual) {
                $cart_writer->addIndividualToCart($item);
            }
        }
        foreach ($families ?? [] as $item) {
            if ($item instanceof Family) {
                $cart_writer->addFamilyToCart($item);
            }
        }
    }
}
