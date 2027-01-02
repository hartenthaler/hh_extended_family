<?php
/*
 * webtrees - extended family parts
 * Copyright (C) 2021 Hermann Hartenthaler. All rights reserved.
 *
 * webtrees: online genealogy / web based family history software
 * Copyright (C) 2021 webtrees development team.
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

/* tbd
 * replace text representation of partner chains by a graphical representation (png/svg)
 */

namespace Hartenthaler\Webtrees\Module\ExtendedFamily;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

// string functions
use function strval;

// array functions
use function count;

/**
 * class Partner_chains
 *
 * data and methods for extended family part "partner_chains"
 */
class Partner_chains extends ExtendedFamilyPart
{
    /**
     * @var object $efpObject data structure for this extended family part
     *
     * common:
     *  ->groups                        array       // not used for this extended family part
     *  ->counts                        FamilyPartCounts
     *  ->partName                      string
     *
     * special for this extended family part:
     *  ->collectionIndividuals         collection
     *  ->collectionFamilies            collection
     *  ->chains                        object
     *          ->node                  object (tree of partner chain nodes ->indi, ->chains, ->filterComment)
     *          ->displayChains[]       array (of chains for proband)
     *          ->chainsCount           int (number of chains for proband)
     *          ->longestChainCount     int (length of the longest chain for proband)
     *          ->longestChains[]       array (all displayed chains of that length)
     *          ->mostDistantPartner    Individual (individual at the end or the longest chain for proband)
     *                                             (first one of them if there are more than one longest chains)
     */

    /**
     * list of const for this module
     */
    public const FILTER_DEAD    = 'a dead person';
    public const FILTER_LIVING  = 'a living person';
    public const FILTER_MALE    = 'not a male person';
    public const FILTER_FEMALE  = 'not a female person';
    public const FILTER_UNKNOWN = 'not a person of diverse or unknown gender';

    /**
     * add members for this specific extended family part and modify $this->efpObject
     * this is the only family part for that the proband is counted as a member
     */
    protected function addEfpMembers()
    {
        $this->efpObject->chains->node = new PartnerChainNode($this->getProband());
        $this->efpObject->collectionIndividuals = WebtreesCompatibility::collection([$this->getProband()]);
        $this->efpObject->collectionFamilies = WebtreesCompatibility::collection();

        $this->addPartnerChainsRecursive($this->efpObject->chains->node);
        $this->efpObject->collectionIndividuals = $this->efpObject->collectionIndividuals->unique(function ($item) {
            return $item->xref();
        });
        $this->efpObject->collectionFamilies = $this->efpObject->collectionFamilies->unique(function ($item) {
            return $item->xref();
        });
    }

    /**
     * add chains of partners recursive
     *
     * @param PartnerChainNode $node with $node->individual is set to an Individual
     */
    private function addPartnerChainsRecursive(PartnerChainNode $node): void
    {
        $newNodes = [];
        $i = 1;
        if ($node->getIndividual() instanceof Individual) {
            foreach ($node->getIndividual()->spouseFamilies() as $family) {
                if (!WebtreesCompatibility::collectionContains($this->efpObject->collectionFamilies, $family)) {
                    foreach ($family->spouses() as $spouse) {
                        if ($spouse->xref() !== $node->getIndividualXref()) {
                            if (!WebtreesCompatibility::collectionContains($this->efpObject->collectionIndividuals, $spouse)) {
                                $this->efpObject->collectionIndividuals->push($spouse);
                                $this->efpObject->collectionFamilies->push($family);
                                $newNode = new PartnerChainNode($spouse);
                                $this->addPartnerChainsRecursive($newNode);
                                $newNodes[$i] = $newNode;
                                $i++;
                            } else {
                                break;
                            }
                        }
                    }
                }
            }
        }
        $node->setChains($newNodes);
    }

    /**
     * filter individuals and count them per sex for this specific extended family part
     */
    protected function filterAndAddCounters($filterOption)
    {
        if ($filterOption !== 'all') {
            $filterOptions = ExtendedFamilySupport::convertfilterOptions($filterOption);
            $this->filterPartnerChainsRecursive($this->efpObject->chains->node, $filterOptions);
            $this->filterCollectionIndividuals($filterOptions);
        }
        $this->efpObject->chains->displayChains = $this->buildDisplayObjectPartnerChains();
        $this->addCountersPartnerChains();
    }

    /**
     * filter individuals in partner chains
     *
     * @param PartnerChainNode $node node in a partner chain array
     * @param array<string,string> $filterOptions [all|only_M|only_F|only_U, all|only_alive|only_dead]
     */
    private function filterPartnerChainsRecursive(PartnerChainNode $node, array $filterOptions)
    {
        if (($filterOptions['alive'] !== 'all') || ($filterOptions['sex'] !== 'all')) {
            if ($node->getIndividual() instanceof Individual) {
                $node->setFilterComment($this->filterPartnerChainsIndividual($node->getIndividual(), $filterOptions));
                foreach ($node->getChains() as $nextNode) {
                    $this->filterPartnerChainsRecursive($nextNode, $filterOptions);
                }
            }
        }
    }

    /**
     * check individual to be filtered
     *
     * @param Individual $individual
     * @param array<string,string> $filterOptions
     * @return string
     */
    private function filterPartnerChainsIndividual(Individual $individual, array $filterOptions): string
    {
        $comment = '';
        if ($filterOptions['alive'] == 'only_alive' && $individual->isDead()) {
            $comment = self::FILTER_DEAD;
        } elseif ($filterOptions['alive'] == 'only_dead' && !$individual->isDead()) {
            $comment = self::FILTER_LIVING;
        } else {                                    // comment for dead/alive is more important than for sex
            if ($filterOptions['sex'] == 'only_M' && !ExtendedFamilySupport::sexMatchesFilter($individual->sex(), $filterOptions['sex'])) {
                $comment = self::FILTER_MALE;
            } elseif ($filterOptions['sex'] == 'only_F' && !ExtendedFamilySupport::sexMatchesFilter($individual->sex(), $filterOptions['sex'])) {
                $comment = self::FILTER_FEMALE;
            } elseif ($filterOptions['sex'] == 'only_U' && !ExtendedFamilySupport::sexMatchesFilter($individual->sex(), $filterOptions['sex'])) {
                $comment = self::FILTER_UNKNOWN;
            }
        }
        return $comment;
    }

    /**
     * filter individuals in collection
     *
     * @param array<string,string> $filterOptions
     */
    protected function filterCollectionIndividuals(array $filterOptions)
    {
        if (($filterOptions['alive'] !== 'all') || ($filterOptions['sex'] !== 'all')) {
            // delete all individuals in collection that fit to a filter option
            $this->efpObject->collectionIndividuals = $this->efpObject->collectionIndividuals->
                filter(function ($individual, $key) use ($filterOptions) {
                    return ($this->filterPartnerChainsIndividual($individual, $filterOptions) == '');
            });
        }
    }

    /**
     * count individuals in partner chains
     */
    private function addCountersPartnerChains()
    {
        $this->setFamilyPartCounts($this->efpObject, $this->countMaleFemale(WebtreesCompatibility::collectionArray($this->efpObject->collectionIndividuals)));
        if ($this->efpObject->counts->allCount > 0) {
            $this->addCountersToFamilyPartObjectPartnerChains();
        }
    }

    /**
     * count individuals for partner chains
     */
    private function addCountersToFamilyPartObjectPartnerChains()
    {
        $chains = $this->efpObject->chains;
        $chains->chainsCount = count($chains->displayChains);
        $chains->longestChainCount = max(array_map('count', $chains->displayChains) ?: [1]);
        $chains->longestChains = array_values(array_filter($chains->displayChains,
            static fn (array $path): bool => count($path) === $chains->longestChainCount));
        $firstPath = $chains->longestChains[0] ?? [];
        $endpoint = $firstPath === [] ? null : $firstPath[array_key_last($firstPath)];
        // Retain the former single-endpoint field for consumers of the result model.
        $chains->mostDistantPartner = $endpoint === null ? $this->getProband()
            : Registry::individualFactory()->make($endpoint->getXref(), $this->getProband()->tree());
        if ($chains->longestChainCount <= 2 && count($chains->node->getChains()) <= 1) {
            $this->setFamilyPartCounts($this->efpObject, new FamilyPartCounts());
        }
    }

    /**
     * build array to display all partner chains
     *
     * @return array<int,array<int,PartnerChainPerson>>
     */
    private function buildDisplayObjectPartnerChains(): array
    {
        $chains = [];
        $this->buildPartnerChainPathsRecursive($this->efpObject->chains->node, [], $chains, 1);

        $chains = array_filter($chains, static fn (array $chain): bool => count($chain) > 1);

        return array_values($chains);
    }

    /**
     * @param PartnerChainNode $node
     * @param array<int,PartnerChainPerson> $path
     * @param array<int,array<int,PartnerChainPerson>> $chains
     * @param int $step
     */
    private function buildPartnerChainPathsRecursive(PartnerChainNode $node, array $path, array &$chains, int $step): void
    {
        $path[] = $this->partnerChainPerson($node, $step);

        if ($node->getChains() === []) {
            $chains[] = $path;
            return;
        }

        foreach ($node->getChains() as $nextNode) {
            $this->buildPartnerChainPathsRecursive($nextNode, $path, $chains, $step + 1);
        }
    }

    /**
     * @param PartnerChainNode $node
     * @param int $step
     * @return PartnerChainPerson
     */
    private function partnerChainPerson(PartnerChainNode $node, int $step): PartnerChainPerson
    {
        if ($node->getFilterComment() !== '') {
            $comment = match ($node->getFilterComment()) {
                self::FILTER_DEAD => I18N::translate('a dead person'),
                self::FILTER_LIVING => I18N::translate('a living person'),
                self::FILTER_MALE => I18N::translate('not a male person'),
                self::FILTER_FEMALE => I18N::translate('not a female person'),
                self::FILTER_UNKNOWN => I18N::translate('not a person of diverse or unknown gender'),
                default => $node->getFilterComment(),
            };

            return new PartnerChainPerson(strval($step), false, $comment, '', $node->getIndividualXref());
        }

        $individual = $node->getIndividual();

        return new PartnerChainPerson(
            strval($step),
            RecordLinks::canLinkIndividual($individual),
            RecordLinks::individualName($individual),
            $individual->url(),
            $individual->xref()
        );
    }
}
