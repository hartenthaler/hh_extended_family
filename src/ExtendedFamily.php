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

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Services\ClippingsCartWriter;
use Illuminate\Support\Collection;

use function in_array;
use function ucfirst;

/**
 * class ExtendedFamily
 *
 * data and methods for extended family
 */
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

    /**
     * @var array<string,array<int,int>> SOSA numbers indexed by individual xref
     */
    private array $sosaNumbers = [];
        
    /**
     * @var $filters                                        array<string,ExtendedFamilyFilterResult> (index is filterOption)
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
        $this->constructFiltersExtendedFamilyParts();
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
            ExtendedFamilySupport::generateChildLabels($proband),
            $this->config->showSosaNumbers ? [ExtendedFamilySupport::generateSosaLabel([1])] : []
        );
    }

    /**
     * construct array of extended family parts for all combinations of filter options
     */
    private function constructFiltersExtendedFamilyParts()
    {
        $variant ='A';     // compare performance of variants A and B, see issue #216
                                // A: build up each filter variant from scratch
                                // B: build for filter option 'all', then copy and reduce/filter this
        if ($variant == 'A') {
            $this->filters = [];
            foreach ($this->config->filterOptions as $filterOption) {
                $extfamObj = new ExtendedFamilyFilterResult();
                $familyParts = $this->buildFamilyPartsForFilter($filterOption);
                foreach ($this->config->shownFamilyParts as $efp => $element) {
                    if (isset($familyParts[$efp])) {
                        $extfamObj->efp->$efp = $familyParts[$efp];
                        if ($efp !== 'godparents_witnesses') {
                            $extfamObj->efp->summary->allCount += $extfamObj->efp->$efp->counts->allCount;
                        }
                    }
                }
                $this->addSosaLabels($extfamObj);
                $this->addSummaryData($extfamObj);
                $this->filters[$filterOption] = $extfamObj;
            }
        } else {
            // build up structure for 'all'
            $extfamObj = new ExtendedFamilyFilterResult();
            $familyParts = $this->buildFamilyPartsForFilter('all');
            foreach ($this->config->shownFamilyParts as $efp => $element) {
                if (isset($familyParts[$efp])) {
                    $extfamObj->efp->$efp = $familyParts[$efp];
                    if ($efp !== 'godparents_witnesses') {
                        $extfamObj->efp->summary->allCount += $extfamObj->efp->$efp->counts->allCount;
                    }
                }
            }
            $this->addSosaLabels($extfamObj);
            $this->addSummaryData($extfamObj);
            $this->filters['all'] = $extfamObj;
            // clone and reduce/filter this filtered object
            foreach ($this->config->filterOptions as $filterOption) {
                if ($filterOption !== 'all') {
                    $this->filters[$filterOption] = clone $this->filters['all'];
                    // using __clone to filter and add counters
                    // sum up ->efp->summary->allCount
                    // replace ->summaryMessageEmptyBlocks
                }
            }
        }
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

            $efpO = ExtendedFamilyPartFactory::create(ucfirst($efp), $this->proband->indi, $filterOption, $this->config->placeFormat, $this->config->stepParentConcept, $this->config->placeDisplay);
            $familyParts[$efp] = $efpO->getEfpObject();
            $seedFamilyParts->$efp = $familyParts[$efp];
        }

        if ($this->config->shownFamilyParts['godparents_witnesses']->enabled ?? false) {
            $efpO = new Godparents_witnesses($this->proband->indi, $filterOption, $this->config->placeFormat, $this->config->stepParentConcept, $seedFamilyParts, $this->config->placeDisplay);
            $familyParts['godparents_witnesses'] = $efpO->getEfpObject();
        }

        return $familyParts;
    }

    /**
     * Add all precomputed summary data used by the summary partial.
     *
     * @param object $extendedFamily
     * @return void
     */
    private function addSummaryData(object $extendedFamily): void
    {
        $individuals = $this->collectAllIndividuals($extendedFamily);

        $extendedFamily->efp->summary->summaryMessageEmptyBlocks = $this->summaryMessageEmptyBlocks($extendedFamily);
        $extendedFamily->efp->summary->allCountUnique = $individuals->count();
        $extendedFamily->efp->summary->statistics = $this->summaryStatistics($individuals);
        $extendedFamily->efp->summary->lineageStatistics = $this->lineageStatistics($extendedFamily);
        $extendedFamily->efp->summary->familyRoleLoops = $this->familyRoleLoopSummary($extendedFamily);
        $this->addDegreeData($extendedFamily);
    }

    /**
     * Add WikiTree-style Degree distances without changing family-part selection.
     * Parent, child, partner, and sibling links each count as one step.
     */
    private function addDegreeData(ExtendedFamilyFilterResult $extendedFamily): void
    {
        $sourceIndividuals = $this->degreeSourceIndividuals($extendedFamily);
        $individuals = $this->degreeIndividuals($sourceIndividuals);
        $members = $this->extendedFamilyMemberIndividuals($extendedFamily);
        $graph = $this->degreeGraph($individuals, $sourceIndividuals);
        $start = $this->proband->indi->xref();
        $shortest = $this->degreeShortestDistances($graph, $start);
        $degreeData = [
            $start => [
                'degrees' => [0],
                'paths' => [strip_tags(ExtendedFamilySupport::individualName($this->proband->indi))],
            ],
        ];

        foreach ($individuals as $xref => $individual) {
            if ($xref === $start || !isset($shortest[$xref])) {
                continue;
            }

            // Keep all shortcut-free routes. This preserves genuinely different
            // longer relationships while excluding detours along a shorter route.
            $paths = $this->degreePaths($graph, $start, $xref);
            $degreeData[$xref] = [
                'degrees' => array_map(static fn (array $path): int => count($path) - 1, $paths),
                'paths' => array_map(fn (array $path): string => $this->degreePathLabel($path, $graph, $individuals), $paths),
            ];
        }

        foreach ($this->collectGroupEntries($extendedFamily) as $entry) {
            $data = $degreeData[$entry->individual->xref()] ?? null;
            if ($data !== null) {
                $entry->degrees = $data['degrees'];
                $entry->degreePaths = $data['paths'];
            }
        }

        $extendedFamily->efp->summary->degreeData = $degreeData;

        $rows = [0 => [$start => $this->proband->indi]];
        foreach ($degreeData as $xref => $data) {
            if (!isset($members[$xref])) {
                continue;
            }

            foreach (array_unique($data['degrees']) as $degree) {
                $rows[$degree][$xref] = $members[$xref];
            }
        }
        ksort($rows);
        foreach ($rows as $degree => $people) {
            uasort($people, function (Individual $a, Individual $b) use ($degree, $degreeData): int {
                $pathA = $this->degreePathSortKey($degreeData[$a->xref()] ?? null, (int) $degree);
                $pathB = $this->degreePathSortKey($degreeData[$b->xref()] ?? null, (int) $degree);
                $comparison = strcasecmp($pathA, $pathB);
                if ($comparison !== 0) {
                    return $comparison;
                }

                $birthA = $a->getBirthDate();
                $birthB = $b->getBirthDate();
                $julianA = $birthA->isOK() ? $birthA->minimumJulianDay() : PHP_INT_MAX;
                $julianB = $birthB->isOK() ? $birthB->minimumJulianDay() : PHP_INT_MAX;

                return $julianA <=> $julianB ?: strcasecmp(strip_tags(ExtendedFamilySupport::individualName($a)), strip_tags(ExtendedFamilySupport::individualName($b)));
            });
            $extendedFamily->efp->summary->degrees[$degree] = ['count' => count($people), 'individuals' => array_values($people)];
        }
    }

    /**
     * Return the people that are explicitly part of the rendered family data.
     *
     * Reference persons are included because they can be the visible bridge to
     * a step/social relationship.  Additional family members are added later
     * as graph-only connector nodes.
     *
     * @param ExtendedFamilyFilterResult $extendedFamily
     * @return array<string,Individual>
     */
    private function degreeSourceIndividuals(ExtendedFamilyFilterResult $extendedFamily): array
    {
        $individuals = [$this->proband->indi->xref() => $this->proband->indi];

        foreach ($this->collectGroupEntries($extendedFamily) as $entry) {
            $individuals[$entry->individual->xref()] = $entry->individual;

            foreach ($entry->referencePersons as $referencePerson) {
                if ($referencePerson instanceof Individual) {
                    $individuals[$referencePerson->xref()] = $referencePerson;
                }
            }
        }

        if (isset($extendedFamily->efp->partner_chains->collectionIndividuals) && is_iterable($extendedFamily->efp->partner_chains->collectionIndividuals)) {
            foreach ($extendedFamily->efp->partner_chains->collectionIndividuals as $individual) {
                if ($individual instanceof Individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        ksort($individuals);

        return $individuals;
    }

    /**
     * Add spouses of the relevant families as graph-only connector nodes.
     *
     * A stepchild of a nephew/niece, for example, is connected through the
     * nephew's partner.  That partner is not necessarily a rendered person,
     * but is required to calculate the path correctly.
     *
     * @param array<string,Individual> $sourceIndividuals
     * @return array<string,Individual>
     */
    private function degreeIndividuals(array $sourceIndividuals): array
    {
        $individuals = $sourceIndividuals;

        foreach ($sourceIndividuals as $individual) {
            $families = array_merge($individual->spouseFamilies()->all(), $individual->childFamilies()->all());

            foreach ($families as $family) {
                foreach ($family->spouses() as $spouse) {
                    $individuals[$spouse->xref()] = $spouse;
                }
            }
        }

        ksort($individuals);

        return $individuals;
    }

    /**
     * Build the Degree graph from the source people only.  Connector nodes
     * participate in these families, but their unrelated families are not
     * traversed and therefore cannot introduce accidental shortcuts.
     *
     * @param array<string,Individual> $individuals
     * @param array<string,Individual> $sourceIndividuals
     */
    private function degreeGraph(array $individuals, array $sourceIndividuals): array
    {
        $graph = array_fill_keys(array_keys($individuals), []);
        $families = [];
        foreach ($sourceIndividuals as $individual) {
            foreach (array_merge($individual->spouseFamilies()->all(), $individual->childFamilies()->all()) as $family) {
                $families[$family->xref()] = $family;
            }
        }
        foreach ($families as $family) {
            $spouses = array_values(array_filter($family->spouses()->all(), static fn (Individual $person): bool => isset($individuals[$person->xref()])));
            $children = array_values(array_filter($family->children()->all(), static fn (Individual $person): bool => isset($individuals[$person->xref()])));
            $this->addDegreeClique($graph, $spouses, 'partner');
            $this->addDegreeClique($graph, $children, 'sibling'); // WikiTree: siblings are directly one Degree apart.
            foreach ($spouses as $parent) {
                foreach ($children as $child) {
                    $graph[$parent->xref()][$child->xref()] = 'child';
                    $graph[$child->xref()][$parent->xref()] = 'parent';
                }
            }
        }
        return $graph;
    }

    private function addDegreeClique(array &$graph, array $people, string $relation): void
    {
        foreach ($people as $left => $person) {
            foreach (array_slice($people, $left + 1) as $other) {
                $graph[$person->xref()][$other->xref()] = $relation;
                $graph[$other->xref()][$person->xref()] = $relation;
            }
        }
    }

    private function degreeShortestDistances(array $graph, string $start): array
    {
        $distances = [$start => 0];
        $queue = [$start];
        while ($queue !== []) {
            $current = array_shift($queue);
            foreach (array_keys($graph[$current] ?? []) as $next) {
                if (!isset($distances[$next])) {
                    $distances[$next] = $distances[$current] + 1;
                    $queue[] = $next;
                }
            }
        }
        return $distances;
    }

    private function degreePaths(array $graph, string $start, string $target): array
    {
        $result = [];
        $visit = function (string $current, array $path) use (&$visit, &$result, $graph, $target): void {
            if ($current === $target) {
                $result[] = $path;
                return;
            }
            foreach (array_keys($graph[$current] ?? []) as $next) {
                if (in_array($next, $path, true)) {
                    continue;
                }

                // An induced path has no edge from the new node to an earlier,
                // non-adjacent node. Such an edge would be a shortcut and would
                // turn this route into a mere detour.
                foreach (array_slice($path, 0, -1) as $earlier) {
                    if (isset($graph[$next][$earlier])) {
                        continue 2;
                    }
                }

                $visit($next, [...$path, $next]);
            }
        };
        $visit($start, [$start]);
        usort($result, static fn (array $a, array $b): int => count($a) <=> count($b) ?: strcmp(implode('|', $a), implode('|', $b)));
        return $result;
    }

    /** @param array<int,string> $path @param array<string,Individual> $individuals */
    private function degreePathLabel(array $path, array $graph, array $individuals): string
    {
        $first = array_shift($path);
        $label = strip_tags(ExtendedFamilySupport::individualName($individuals[$first]));
        $previous = $first;

        foreach ($path as $xref) {
            $relationship = ExtendedFamilySupport::relationshipNameToProband($individuals[$xref], $individuals[$previous]);
            if ($relationship === '') {
                $relationship = $this->degreeFallbackRelationship($graph[$previous][$xref] ?? '', $individuals[$xref]);
            }
            $label .= ' → ' . $relationship . ' ' . strip_tags(ExtendedFamilySupport::individualName($individuals[$xref]));
            $previous = $xref;
        }

        return $label;
    }

    private function degreeFallbackRelationship(string $relation, Individual $person): string
    {
        return match ($relation) {
            'parent' => match ($person->sex()) {
                'M' => MoreI18N::xlate('Father'),
                'F' => MoreI18N::xlate('Mother'),
                default => MoreI18N::xlate('Parent'),
            },
            'child' => match ($person->sex()) {
                'M' => MoreI18N::xlate('Son'),
                'F' => MoreI18N::xlate('Daughter'),
                default => MoreI18N::xlate('Child'),
            },
            'sibling' => match ($person->sex()) {
                'M' => MoreI18N::xlate('Brother'),
                'F' => MoreI18N::xlate('Sister'),
                default => MoreI18N::xlate('Sibling'),
            },
            default => MoreI18N::xlate('Partner'),
        };
    }

    /** @param array{degrees:array<int,int>,paths:array<int,string>}|null $data */
    private function degreePathSortKey(?array $data, int $degree): string
    {
        if ($degree === 0) {
            return '';
        }

        $paths = [];
        foreach ($data['degrees'] ?? [] as $index => $pathDegree) {
            if ($pathDegree === $degree) {
                $paths[] = $data['paths'][$index];
            }
        }
        sort($paths, SORT_NATURAL | SORT_FLAG_CASE);

        return $paths[0] ?? '';
    }

    /**
     * Detect compact family role loops in the displayed extended-family graph.
     *
     * The graph follows the kinship-network idea of directed filiation arcs and
     * undirected marriage edges, but reports only closed paths that contain a
     * spouse edge and a non-trivial parent-child path.
     *
     * @param object $extendedFamily
     * @return FamilyRoleLoopSummary
     */
    private function familyRoleLoopSummary(object $extendedFamily): FamilyRoleLoopSummary
    {
        $individuals = $this->extendedFamilyMemberIndividuals($extendedFamily);

        if (count($individuals) < 4) {
            return new FamilyRoleLoopSummary();
        }

        $graph = $this->familyRoleLoopGraph($individuals);
        $loops = [];
        $seen = [];

        foreach ($graph['spouseEdges'] as $spouseEdge) {
            $path = $this->shortestReportableFamilyRoleLoopPath($graph, $spouseEdge);

            if ($path === null) {
                continue;
            }

            $cycleXrefs = array_merge([$spouseEdge['a']], $path['nodes']);
            $cycleEdges = array_merge([$spouseEdge], $path['edges']);

            if (!$this->isReportableFamilyRoleLoop($cycleXrefs, $cycleEdges)) {
                continue;
            }

            $cycleKey = $this->canonicalFamilyRoleLoopKey($cycleXrefs);
            if (isset($seen[$cycleKey])) {
                continue;
            }

            $seen[$cycleKey] = true;
            $loops[] = $this->familyRoleLoopFromCycle($cycleXrefs, $cycleEdges, $individuals);

            if (count($loops) >= 3) {
                break;
            }
        }

        return new FamilyRoleLoopSummary($loops);
    }

    /**
     * Return exactly the people who count as members of the extended family.
     *
     * @param object $extendedFamily
     * @return array<string,Individual>
     */
    private function extendedFamilyMemberIndividuals(object $extendedFamily): array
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
     * @param array<string,Individual> $individuals
     * @return array{adjacency:array<string,array<int,array<string,mixed>>>,spouseEdges:array<int,array<string,mixed>>}
     */
    private function familyRoleLoopGraph(array $individuals): array
    {
        $edges = [];
        $adjacency = [];
        $spouseEdges = [];

        foreach ($individuals as $xref => $individual) {
            $adjacency[$xref] = [];
        }

        foreach ($individuals as $individual) {
            foreach ($individual->spouseFamilies() as $family) {
                $this->addFamilyRoleLoopFamilyEdges($family, $individuals, $edges, $adjacency, $spouseEdges);
            }

            foreach ($individual->childFamilies() as $family) {
                $this->addFamilyRoleLoopFamilyEdges($family, $individuals, $edges, $adjacency, $spouseEdges);
            }
        }

        usort($spouseEdges, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        return [
            'adjacency' => $adjacency,
            'spouseEdges' => $spouseEdges,
        ];
    }

    /**
     * @param array<string,Individual> $individuals
     * @param array<string,array<string,mixed>> $edges
     * @param array<string,array<int,array<string,mixed>>> $adjacency
     * @param array<int,array<string,mixed>> $spouseEdges
     */
    private function addFamilyRoleLoopFamilyEdges(Family $family, array $individuals, array &$edges, array &$adjacency, array &$spouseEdges): void
    {
        $spouses = $family->spouses();
        $spouses = $spouses instanceof Collection
            ? $spouses->filter(static fn (Individual $individual): bool => isset($individuals[$individual->xref()]))->values()->all()
            : array_values(array_filter(
                $spouses,
                static fn (Individual $individual): bool => isset($individuals[$individual->xref()])
            ));

        for ($left = 0; $left < count($spouses); $left++) {
            for ($right = $left + 1; $right < count($spouses); $right++) {
                $edge = $this->addFamilyRoleLoopEdge('spouse', $spouses[$left], $spouses[$right], $family, $edges, $adjacency);
                if ($edge !== null) {
                    $spouseEdges[] = $edge;
                }
            }
        }

        foreach ($family->children() as $child) {
            if (!isset($individuals[$child->xref()])) {
                continue;
            }

            foreach ($spouses as $parent) {
                $this->addFamilyRoleLoopEdge('descent', $parent, $child, $family, $edges, $adjacency);
            }
        }
    }

    /**
     * @param array<string,array<string,mixed>> $edges
     * @param array<string,array<int,array<string,mixed>>> $adjacency
     * @return array<string,mixed>|null
     */
    private function addFamilyRoleLoopEdge(string $type, Individual $from, Individual $to, Family $family, array &$edges, array &$adjacency): ?array
    {
        if ($from->xref() === $to->xref()) {
            return null;
        }

        $pair = [$from->xref(), $to->xref()];
        sort($pair);
        $id = $type . ':' . $family->xref() . ':' . implode(':', $pair);

        if (isset($edges[$id])) {
            return null;
        }

        $edge = [
            'id' => $id,
            'type' => $type,
            'a' => $type === 'descent' ? $from->xref() : $pair[0],
            'b' => $type === 'descent' ? $to->xref() : $pair[1],
            'familyXref' => $family->xref(),
        ];

        $edges[$id] = $edge;
        $adjacency[$from->xref()][] = $edge;
        $adjacency[$to->xref()][] = $edge;

        return $edge;
    }

    /**
     * @param array{adjacency:array<string,array<int,array<string,mixed>>>,spouseEdges:array<int,array<string,mixed>>} $graph
     * @param array<string,mixed> $spouseEdge
     * @return array{nodes:array<int,string>,edges:array<int,array<string,mixed>>}|null
     */
    private function shortestReportableFamilyRoleLoopPath(array $graph, array $spouseEdge): ?array
    {
        $startXref = $spouseEdge['b'];
        $targetXref = $spouseEdge['a'];
        $queue = [[
            'xref' => $startXref,
            'nodes' => [$startXref],
            'edges' => [],
        ]];

        while ($queue !== []) {
            $current = array_shift($queue);

            if (count($current['edges']) >= 8) {
                continue;
            }

            foreach ($graph['adjacency'][$current['xref']] ?? [] as $edge) {
                if ($edge['id'] === $spouseEdge['id']) {
                    continue;
                }

                $nextXref = $edge['a'] === $current['xref'] ? $edge['b'] : $edge['a'];
                if (in_array($nextXref, $current['nodes'], true) && $nextXref !== $targetXref) {
                    continue;
                }

                $nodes = [...$current['nodes'], $nextXref];
                $edges = [...$current['edges'], $edge];

                if ($nextXref === $targetXref) {
                    if ($this->isReportableFamilyRoleLoop(array_merge([$spouseEdge['a']], $nodes), array_merge([$spouseEdge], $edges))) {
                        return [
                            'nodes' => $nodes,
                            'edges' => $edges,
                        ];
                    }

                    continue;
                }

                $queue[] = [
                    'xref' => $nextXref,
                    'nodes' => $nodes,
                    'edges' => $edges,
                ];
            }
        }

        return null;
    }

    /**
     * @param array<int,string> $cycleXrefs
     * @param array<int,array<string,mixed>> $cycleEdges
     */
    private function isReportableFamilyRoleLoop(array $cycleXrefs, array $cycleEdges): bool
    {
        $distinctXrefs = array_unique($cycleXrefs);
        $spouseEdgeCount = count(array_filter($cycleEdges, static fn (array $edge): bool => $edge['type'] === 'spouse'));
        $descentEdgeCount = count(array_filter($cycleEdges, static fn (array $edge): bool => $edge['type'] === 'descent'));

        return count($distinctXrefs) >= 4 && $spouseEdgeCount >= 1 && $descentEdgeCount >= 1;
    }

    /**
     * @param array<int,string> $cycleXrefs
     */
    private function canonicalFamilyRoleLoopKey(array $cycleXrefs): string
    {
        if (count($cycleXrefs) > 1 && $cycleXrefs[0] === $cycleXrefs[count($cycleXrefs) - 1]) {
            array_pop($cycleXrefs);
        }

        $variants = [];
        foreach ([$cycleXrefs, array_reverse($cycleXrefs)] as $xrefs) {
            $count = count($xrefs);
            for ($offset = 0; $offset < $count; $offset++) {
                $variants[] = implode('>', array_merge(array_slice($xrefs, $offset), array_slice($xrefs, 0, $offset)));
            }
        }

        sort($variants);

        return $variants[0] ?? '';
    }

    /**
     * @param array<int,string> $cycleXrefs
     * @param array<int,array<string,mixed>> $cycleEdges
     * @param array<string,Individual> $individuals
     */
    private function familyRoleLoopFromCycle(array $cycleXrefs, array $cycleEdges, array $individuals): FamilyRoleLoop
    {
        $steps = [];
        $familyXrefs = [];
        $spouseEdgeCount = 0;
        $descentEdgeCount = 0;

        foreach ($cycleEdges as $index => $edge) {
            $individual = $individuals[$cycleXrefs[$index]];
            $familyXrefs[$edge['familyXref']] = $edge['familyXref'];
            $spouseEdgeCount += $edge['type'] === 'spouse' ? 1 : 0;
            $descentEdgeCount += $edge['type'] === 'descent' ? 1 : 0;
            $canShow = ExtendedFamilySupport::canLinkIndividual($individual);

            $steps[] = new FamilyRoleLoopStep(
                $individual,
                $this->familyRoleLoopRelationLabel($edge, $cycleXrefs[$index]),
                $edge['type'],
                $canShow,
                ExtendedFamilySupport::individualName($individual),
                $canShow ? $individual->url() : ''
            );
        }

        $closingIndividual = $individuals[$cycleXrefs[count($cycleXrefs) - 1]];
        $steps[] = new FamilyRoleLoopStep(
            $closingIndividual,
            '',
            '',
            ExtendedFamilySupport::canLinkIndividual($closingIndividual),
            ExtendedFamilySupport::individualName($closingIndividual),
            ExtendedFamilySupport::canLinkIndividual($closingIndividual) ? $closingIndividual->url() : ''
        );

        return new FamilyRoleLoop(
            $steps,
            $spouseEdgeCount,
            $descentEdgeCount,
            array_values($familyXrefs)
        );
    }

    /**
     * @param array<string,mixed> $edge
     */
    private function familyRoleLoopRelationLabel(array $edge, string $fromXref): string
    {
        if ($edge['type'] === 'spouse') {
            return I18N::translate('spouse of');
        }

        return $edge['a'] === $fromXref
            ? I18N::translate('parent of')
            : I18N::translate('child of');
    }

    /**
     * Add SOSA labels to biological ancestors in one filtered result.
     *
     * @param ExtendedFamilyFilterResult $extendedFamily
     * @return void
     */
    private function addSosaLabels(ExtendedFamilyFilterResult $extendedFamily): void
    {
        if (!$this->config->showSosaNumbers) {
            return;
        }

        $sosaNumbers = $this->sosaNumbers();

        foreach ($this->collectGroupEntries($extendedFamily) as $entry) {
            $xref = $entry->individual->xref();

            if (isset($sosaNumbers[$xref])) {
                $entry->sosaLabels[] = ExtendedFamilySupport::generateSosaLabel($sosaNumbers[$xref]);
            }
        }
    }

    /**
     * Collect all group entries from one filtered result.
     *
     * @param ExtendedFamilyFilterResult $extendedFamily
     * @return array<int,GroupEntry>
     */
    private function collectGroupEntries(ExtendedFamilyFilterResult $extendedFamily): array
    {
        $entries = [];

        foreach (ExtendedFamilySupport::listFamilyParts() as $familyPart) {
            if (!isset($extendedFamily->efp->$familyPart->groups) || !is_iterable($extendedFamily->efp->$familyPart->groups)) {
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
     * SOSA numbers for the proband and biological ancestors shown by this module.
     *
     * @return array<string,array<int,int>>
     */
    private function sosaNumbers(): array
    {
        if ($this->sosaNumbers !== []) {
            return $this->sosaNumbers;
        }

        $ancestors = [1 => $this->proband->indi];
        $queue = [1];
        $max = 2 ** 3;

        while ($queue !== []) {
            $sosaNumber = array_shift($queue);
            $individual = $ancestors[$sosaNumber];
            $this->sosaNumbers[$individual->xref()][] = $sosaNumber;

            if ($sosaNumber >= $max) {
                continue;
            }

            $family = $this->biologicalChildFamily($individual);

            if ($family instanceof Family) {
                if ($family->husband() instanceof Individual) {
                    $ancestors[$sosaNumber * 2] = $family->husband();
                    $queue[] = $sosaNumber * 2;
                }

                if ($family->wife() instanceof Individual) {
                    $ancestors[$sosaNumber * 2 + 1] = $family->wife();
                    $queue[] = $sosaNumber * 2 + 1;
                }
            }
        }

        foreach ($this->sosaNumbers as &$numbers) {
            sort($numbers);
        }

        return $this->sosaNumbers;
    }

    /**
     * First family in which the individual is linked as biological child.
     *
     * @param Individual $individual
     * @return Family|null
     */
    private function biologicalChildFamily(Individual $individual): ?Family
    {
        foreach ($individual->childFamilies() as $family) {
            if ($this->isBiologicalChildInFamily($individual, $family)) {
                return $family;
            }
        }

        return null;
    }

    /**
     * Calculate ancestor and descendant statistics for selected direct-line family parts.
     *
     * @param object $extendedFamily
     * @return LineageStatistics
     */
    private function lineageStatistics(object $extendedFamily): LineageStatistics
    {
        $statistics = new LineageStatistics();

        $ancestorRows = $this->lineageRows($extendedFamily, 'ancestors');
        if (count($ancestorRows) > 1) {
            $statistics->ancestors = $this->lineageSummary($ancestorRows);
        }

        $descendantRows = $this->lineageRows($extendedFamily, 'descendants');
        if (count($descendantRows) > 1) {
            $statistics->descendants = $this->lineageSummary($descendantRows);
        }

        if ($statistics->ancestors !== null || $statistics->descendants !== null) {
            $statistics->combined = $this->combinedLineageSummary($ancestorRows, $descendantRows);
            $statistics->implex = $this->lineageImplexSummary($ancestorRows, $descendantRows);
        }

        return $statistics;
    }

    /**
     * Build rows for direct ancestor or descendant statistics.
     *
     * @param object $extendedFamily
     * @param string $direction
     * @return array<int,LineageRow>
     */
    private function lineageRows(object $extendedFamily, string $direction): array
    {
        $rows = [
            $this->lineageRow(1, 'self', [$this->proband->indi], [$this->proband->indi]),
        ];

        $parts = $direction === 'ancestors'
            ? [
                2 => ['parents', 'parents'],
                3 => ['grandparents', 'grandparents'],
                4 => ['great_grandparents', 'great-grandparents'],
            ]
            : [
                2 => ['children', 'children'],
                3 => ['grandchildren', 'grandchildren'],
                4 => ['great_grandchildren', 'great-grandchildren'],
            ];

        foreach ($parts as $generation => [$familyPart, $relation]) {
            if (!isset($extendedFamily->efp->$familyPart)) {
                continue;
            }

            $individuals = $this->collectIndividualsFromFamilyPart($extendedFamily->efp->$familyPart);
            if (count($individuals) === 0) {
                continue;
            }

            $biologicalIndividuals = $this->collectBiologicalIndividualsFromFamilyPart($familyPart, $extendedFamily->efp->$familyPart);
            $rows[] = $this->lineageRow($generation, $relation, $individuals, $biologicalIndividuals);
        }

        $this->addGenerationLengths($rows, $direction);

        return $rows;
    }

    /**
     * @param object $familyPart
     * @return array<int,Individual>
     */
    private function collectIndividualsFromFamilyPart(object $familyPart): array
    {
        $individuals = [];

        if (!isset($familyPart->groups) || !is_iterable($familyPart->groups)) {
            return [];
        }

        foreach ($familyPart->groups as $group) {
            if (!isset($group->entries) || !is_iterable($group->entries)) {
                continue;
            }

            foreach ($group->entries as $entry) {
                $individual = $entry->individual ?? null;
                if ($individual instanceof Individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        return array_values($individuals);
    }

    /**
     * @param string $familyPartName
     * @param object $familyPart
     * @return array<int,Individual>
     */
    private function collectBiologicalIndividualsFromFamilyPart(string $familyPartName, object $familyPart): array
    {
        $individuals = [];

        if (!isset($familyPart->groups) || !is_iterable($familyPart->groups)) {
            return [];
        }

        foreach ($familyPart->groups as $group) {
            if (!$this->isBiologicalLineageGroup($familyPartName, $group->groupName ?? '')) {
                continue;
            }

            foreach ($group->entries ?? [] as $entry) {
                $individual = $entry->individual ?? null;
                if ($individual instanceof Individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        return array_values($individuals);
    }

    /**
     * @param string $familyPartName
     * @param string $groupName
     * @return bool
     */
    private function isBiologicalLineageGroup(string $familyPartName, string $groupName): bool
    {
        return match ($familyPartName) {
            'parents' => $groupName === Parents::GROUP_PARENTS_BIO,
            'grandparents' => in_array($groupName, [
                Grandparents::GROUP_GRANDPARENTS_FATHER_BIO,
                Grandparents::GROUP_GRANDPARENTS_MOTHER_BIO,
                Grandparents::GROUP_GRANDPARENTS_U_BIO,
            ], true),
            'great_grandparents' => in_array($groupName, [
                Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_BIO,
                Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_BIO,
                Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_BIO,
            ], true),
            'children' => $groupName === Children::GROUP_CHILDREN_BIO,
            'grandchildren' => $groupName === Grandchildren::GROUP_GRANDCHILDREN_BIO,
            'great_grandchildren' => $groupName === Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIO,
            default => false,
        };
    }

    /**
     * @param int $generation
     * @param string $relation
     * @param array<int,Individual> $individuals
     * @param array<int,Individual> $biologicalIndividuals
     * @return LineageRow
     */
    private function lineageRow(int $generation, string $relation, array $individuals, array $biologicalIndividuals): LineageRow
    {
        $birthYears = [];
        $marriageAges = [];
        $lifespans = [];
        $childrenCounts = [];

        foreach ($individuals as $individual) {
            $birthYear = $this->individualBirthYear($individual);
            if ($birthYear !== null) {
                $birthYears[] = $birthYear;
            }

            $marriageAge = $this->individualFirstMarriageAge($individual);
            if ($marriageAge !== null) {
                $marriageAges[] = $marriageAge;
            }

            $lifespan = $this->individualLifespan($individual);
            if ($lifespan !== null) {
                $lifespans[] = $lifespan;
            }
        }

        foreach ($biologicalIndividuals as $individual) {
            $childrenCounts[] = $this->biologicalChildrenCount($individual);
        }

        return new LineageRow(
            $generation,
            $relation,
            $individuals,
            count($individuals),
            count(array_filter($individuals, static fn (Individual $individual): bool => !$individual->isDead())),
            count(array_filter($individuals, static fn (Individual $individual): bool => $individual->isDead())),
            count($biologicalIndividuals),
            count($birthYears),
            count(array_filter($biologicalIndividuals, fn (Individual $individual): bool => $this->individualBirthYear($individual) !== null)),
            $birthYears === [] ? null : min($birthYears),
            $birthYears === [] ? null : max($birthYears),
            $this->averageRounded($birthYears),
            $this->averageRounded($marriageAges),
            null,
            $this->averageRounded($lifespans),
            $this->averageToOneDecimal($childrenCounts)
        );
    }

    /**
     * @param array<int,LineageRow> $rows
     * @param string $direction
     * @return void
     */
    private function addGenerationLengths(array &$rows, string $direction): void
    {
        foreach ($rows as $index => $row) {
            if ($index === 0 || $row->averageBirthYear === null || $rows[$index - 1]->averageBirthYear === null) {
                continue;
            }

            $generationGap = max(1, $row->generation - $rows[$index - 1]->generation);
            $birthYearDifference = $direction === 'ancestors'
                ? $rows[$index - 1]->averageBirthYear - $row->averageBirthYear
                : $row->averageBirthYear - $rows[$index - 1]->averageBirthYear;

            $row->generationLength = (int) round($birthYearDifference / $generationGap);
        }
    }

    /**
     * @param array<int,LineageRow> $rows
     * @return LineageSummary
     */
    private function lineageSummary(array $rows): LineageSummary
    {
        $individuals = [];
        foreach ($rows as $row) {
            foreach ($row->individuals as $individual) {
                $individuals[$individual->xref()] = $individual;
            }
        }

        $generationLengths = array_values(array_filter(
            array_map(static fn (LineageRow $row): ?int => $row->generationLength, $rows),
            static fn (?int $length): bool => $length !== null && $length > 0
        ));
        $lifespans = [];

        foreach ($individuals as $individual) {
            $lifespan = $this->individualLifespan($individual);
            if ($lifespan !== null) {
                $lifespans[] = $lifespan;
            }
        }

        return new LineageSummary(
            $rows,
            $this->averageRounded($generationLengths),
            $this->averageRounded($lifespans),
            $this->oldestIndividuals($individuals),
            $this->oldestIndividuals($individuals, 'M'),
            $this->oldestIndividuals($individuals, 'F')
        );
    }

    /**
     * @param array<int,LineageRow> $ancestorRows
     * @param array<int,LineageRow> $descendantRows
     * @return LineageSummary
     */
    private function combinedLineageSummary(array $ancestorRows, array $descendantRows): LineageSummary
    {
        $individuals = [];
        $generationLengths = [];
        $lifespans = [];

        foreach ([$ancestorRows, $descendantRows] as $rows) {
            foreach ($rows as $row) {
                if ($row->generationLength !== null && $row->generationLength > 0) {
                    $generationLengths[] = $row->generationLength;
                }

                foreach ($row->individuals as $individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        foreach ($individuals as $individual) {
            $lifespan = $this->individualLifespan($individual);
            if ($lifespan !== null) {
                $lifespans[] = $lifespan;
            }
        }

        return new LineageSummary(
            [],
            $this->averageRounded($generationLengths),
            $this->averageRounded($lifespans),
            $this->oldestIndividuals($individuals),
            $this->oldestIndividuals($individuals, 'M'),
            $this->oldestIndividuals($individuals, 'F')
        );
    }

    /**
     * Detect repeated biological ancestor/descendant positions in the selected direct-line generations.
     *
     * @param array<int,LineageRow> $ancestorRows
     * @param array<int,LineageRow> $descendantRows
     * @return LineageImplexSummary
     */
    private function lineageImplexSummary(array $ancestorRows, array $descendantRows): LineageImplexSummary
    {
        $ancestorDepth = $this->maxLineageDepth($ancestorRows);
        $descendantDepth = $this->maxLineageDepth($descendantRows);

        $ancestors = $ancestorDepth > 0 ? $this->repeatedLineagePositions($ancestorDepth, 'ancestors') : [];
        $descendants = $descendantDepth > 0 ? $this->repeatedLineagePositions($descendantDepth, 'descendants') : [];

        return new LineageImplexSummary(
            $ancestors,
            $descendants,
            $ancestors !== [],
            $descendants !== [],
            $ancestors !== [] || $descendants !== []
        );
    }

    /**
     * @param array<int,LineageRow> $rows
     * @return int
     */
    private function maxLineageDepth(array $rows): int
    {
        $maxDepth = 0;

        foreach ($rows as $row) {
            $maxDepth = max($maxDepth, (int) $row->generation - 1);
        }

        return $maxDepth;
    }

    /**
     * @param int $maxDepth
     * @param string $direction
     * @return array<string,RepeatedLineagePerson>
     */
    private function repeatedLineagePositions(int $maxDepth, string $direction): array
    {
        $positionsByXref = [];
        $current = [[
            'individual' => $this->proband->indi,
            'path' => [$this->proband->indi->xref()],
        ]];

        for ($depth = 1; $depth <= $maxDepth; $depth++) {
            $next = [];

            foreach ($current as $position) {
                $relatives = $direction === 'ancestors'
                    ? $this->biologicalParents($position['individual'])
                    : $this->biologicalChildren($position['individual']);

                foreach ($relatives as $relative) {
                    $path = [...$position['path'], $relative->xref()];
                    $pathKey = implode('>', $path);
                    $positionsByXref[$relative->xref()]['individual'] = $relative;
                    $positionsByXref[$relative->xref()]['paths'][$pathKey] = $path;
                    $positionsByXref[$relative->xref()]['generations'][$depth] = true;

                    if (!in_array($relative->xref(), $position['path'], true)) {
                        $next[] = [
                            'individual' => $relative,
                            'path' => $path,
                        ];
                    }
                }
            }

            $current = $next;
        }

        $repeated = [];
        foreach ($positionsByXref as $xref => $position) {
            $pathCount = count($position['paths'] ?? []);

            if ($pathCount > 1) {
                $repeated[$xref] = new RepeatedLineagePerson(
                    $position['individual'],
                    $pathCount,
                    array_keys($position['generations'] ?? [])
                );
            }
        }

        uasort($repeated, static fn (RepeatedLineagePerson $a, RepeatedLineagePerson $b): int => $b->pathCount <=> $a->pathCount ?: ExtendedFamilySupport::individualName($a->individual) <=> ExtendedFamilySupport::individualName($b->individual));

        return $repeated;
    }

    /**
     * @param Individual $individual
     * @return array<string,Individual>
     */
    private function biologicalParents(Individual $individual): array
    {
        $parents = [];

        foreach ($individual->childFamilies() as $family) {
            if (!$this->isBiologicalChildInFamily($individual, $family)) {
                continue;
            }

            foreach ($family->spouses() as $parent) {
                $parents[$parent->xref()] = $parent;
            }
        }

        return $parents;
    }

    /**
     * @param Individual $individual
     * @return array<string,Individual>
     */
    private function biologicalChildren(Individual $individual): array
    {
        $children = [];

        foreach ($individual->spouseFamilies() as $family) {
            foreach ($family->children() as $child) {
                if ($this->isBiologicalChildInFamily($child, $family)) {
                    $children[$child->xref()] = $child;
                }
            }
        }

        return $children;
    }

    /**
     * @param Individual $individual
     * @return int|null
     */
    private function individualBirthYear(Individual $individual): ?int
    {
        $birthDate = $individual->getBirthDate();

        if (!$birthDate->isOK()) {
            return null;
        }

        $year = $birthDate->gregorianYear();

        return $year === 0 ? null : $year;
    }

    /**
     * @param Individual $individual
     * @return int|null
     */
    private function individualLifespan(Individual $individual): ?int
    {
        $birthDate = $individual->getBirthDate();
        $deathDate = $individual->getDeathDate();

        if (!$birthDate->isOK() || !$deathDate->isOK()) {
            return null;
        }

        return max(0, (int) round(($deathDate->julianDay() - $birthDate->julianDay()) / 365.2425));
    }

    /**
     * @param Individual $individual
     * @return int|null
     */
    private function individualFirstMarriageAge(Individual $individual): ?int
    {
        $birthDate = $individual->getBirthDate();

        if (!$birthDate->isOK()) {
            return null;
        }

        $marriageJulianDay = null;
        foreach ($individual->spouseFamilies() as $family) {
            $marriageDate = $family->getMarriageDate();

            if ($marriageDate->isOK() && ($marriageJulianDay === null || $marriageDate->julianDay() < $marriageJulianDay)) {
                $marriageJulianDay = $marriageDate->julianDay();
            }
        }

        if ($marriageJulianDay === null || $marriageJulianDay < $birthDate->julianDay()) {
            return null;
        }

        return (int) round(($marriageJulianDay - $birthDate->julianDay()) / 365.2425);
    }

    /**
     * @param Individual $individual
     * @return int
     */
    private function biologicalChildrenCount(Individual $individual): int
    {
        return count($this->biologicalChildren($individual));
    }

    /**
     * Is this individual a biological child in this family?
     *
     * @param Individual $individual
     * @param Family $family
     * @return bool
     */
    private function isBiologicalChildInFamily(Individual $individual, Family $family): bool
    {
        $fact = $individual->facts(['FAMC'])->first(static fn (Fact $fact): bool => $fact->value() === '@' . $family->xref() . '@');

        if ($fact instanceof Fact) {
            return ($fact->attribute('PEDI') ?: PedigreeLinkageType::VALUE_BIRTH) === PedigreeLinkageType::VALUE_BIRTH;
        }

        return true;
    }

    /**
     * @param array<int,int> $values
     * @return int|null
     */
    private function averageRounded(array $values): ?int
    {
        if ($values === []) {
            return null;
        }

        return (int) round(array_sum($values) / count($values));
    }

    /**
     * @param array<int,int|float> $values
     */
    private function averageToOneDecimal(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        return round(array_sum($values) / count($values), 1);
    }

    /**
     * @param array<string,Individual> $individuals
     * @param string|null $sex
     * @return OldestIndividuals|null
     */
    private function oldestIndividuals(array $individuals, ?string $sex = null): ?OldestIndividuals
    {
        $oldest = [];
        $oldestAge = null;

        foreach ($individuals as $individual) {
            if ($sex !== null && $individual->sex() !== $sex) {
                continue;
            }

            $lifespan = $this->individualLifespan($individual);
            if ($lifespan === null) {
                continue;
            }

            if ($oldestAge === null || $lifespan > $oldestAge) {
                $oldestAge = $lifespan;
                $oldest = [$individual];
            } elseif ($lifespan === $oldestAge) {
                $oldest[] = $individual;
            }
        }

        if ($oldestAge === null) {
            return null;
        }

        return new OldestIndividuals($oldestAge, $oldest);
    }

    /**
     * Calculate optional summary statistics for the unique individuals currently shown.
     *
     * @param Collection<int,Individual> $individuals
     * @return SummaryStatistics
     */
    private function summaryStatistics(Collection $individuals): SummaryStatistics
    {
        $total = $individuals->count();

        $livingCount = 0;
        $deceasedCount = 0;
        $maleCount = 0;
        $femaleCount = 0;
        $otherSexCount = 0;
        $earliestBirthDate = null;
        $earliestBirthJulianDay = PHP_INT_MAX;
        $latestDeathDate = null;
        $latestDeathJulianDay = 0;

        foreach ($individuals as $individual) {
            if ($individual->isDead()) {
                $deceasedCount++;
            } else {
                $livingCount++;
            }

            if ($individual->sex() === 'M') {
                $maleCount++;
            } elseif ($individual->sex() === 'F') {
                $femaleCount++;
            } else {
                $otherSexCount++;
            }

            $birthDate = $individual->getBirthDate();
            if ($birthDate->isOK() && $birthDate->minimumJulianDay() < $earliestBirthJulianDay) {
                $earliestBirthDate = $birthDate;
                $earliestBirthJulianDay = $birthDate->minimumJulianDay();
            }

            $deathDate = $individual->getDeathDate();
            if ($deathDate->isOK() && $deathDate->maximumJulianDay() > $latestDeathJulianDay) {
                $latestDeathDate = $deathDate;
                $latestDeathJulianDay = $deathDate->maximumJulianDay();
            }
        }

        $living = new LivingStatistics(
            $livingCount > 0 && $deceasedCount > 0,
            $livingCount,
            $deceasedCount,
            $total > 0 ? $livingCount / $total : 0,
            $total > 0 ? $deceasedCount / $total : 0
        );

        $sexCategoriesShown = count(array_filter([$maleCount, $femaleCount, $otherSexCount], static fn (int $count): bool => $count > 0));
        $sex = new SexStatistics(
            $sexCategoriesShown > 1,
            $maleCount,
            $femaleCount,
            $otherSexCount,
            $total > 0 ? $maleCount / $total : 0,
            $total > 0 ? $femaleCount / $total : 0,
            $total > 0 ? $otherSexCount / $total : 0
        );

        $dateRangeEndJulianDay = $livingCount > 0 ? WebtreesCompatibility::todayJulianDay() : $latestDeathJulianDay;
        $dateRange = new DateRangeStatistics(
            $earliestBirthDate !== null && $dateRangeEndJulianDay > 0 && $earliestBirthJulianDay < $dateRangeEndJulianDay,
            $earliestBirthDate?->display(),
            $earliestBirthDate instanceof Date ? $this->summaryDateType($earliestBirthDate) : null,
            $livingCount > 0 ? null : $latestDeathDate?->display(),
            $livingCount > 0 ? 'today' : ($latestDeathDate instanceof Date ? $this->summaryDateType($latestDeathDate) : null),
            $livingCount > 0
        );

        return new SummaryStatistics($living, $sex, $dateRange);
    }

    /**
     * Distinguish year-only dates from fuller dates for grammatical date ranges.
     *
     * @param Date $date
     * @return string
     */
    private function summaryDateType(Date $date): string
    {
        $minimumDate = $date->minimumDate();

        return $minimumDate->month === 0 && $minimumDate->day === 0 ? 'year' : 'date';
    }

    /**
     * generate list of empty family parts (blocks) (needed for showEmptyBlock == 1)
     *
     * @param object $extendedFamily
     * @return array<int,string>
     */
    private function summaryMessageEmptyBlocks(object $extendedFamily): array
    {
        $emptyBlocks = [];
        foreach ($extendedFamily->efp as $propName => $propValue) {
            if ($propName !== 'summary' &&
                $extendedFamily->efp->$propName->counts->allCount === 0) {
                $emptyBlocks[] = $propName;
            }
        }
        return $emptyBlocks;
    }

    /**
     * collect all members of the extended family (individuals)
     * including the proband, maybe excluding the additional members of the partner chains
     *
     * @param object $extendedFamily
     * @return Collection
     */
    public function collectAllIndividuals(object $extendedFamily): Collection
    {
        $collection = new Collection();
        $this->addIndividualToCollection($collection, $this->proband->indi);

        foreach ($extendedFamily->efp as $propName => $propValue) {
            if ($propName === 'summary') {
                continue;
            }

            if ($propName === 'godparents_witnesses') {
                continue;
            }

            if ($propName === 'partner_chains') {
                if ($this->config->countPartnerChainsToTotal && isset($propValue->collectionIndividuals) && is_iterable($propValue->collectionIndividuals)) {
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
    public function collectAllFamilies(object $extendedFamily): Collection
    {
        $collection = new Collection();
        foreach ($extendedFamily->efp as $propName => $propValue) {
            if ($propName === 'summary') {
                continue;
            }

            if ($propName === 'godparents_witnesses') {
                continue;
            }

            if ($propName === 'partner_chains') {
                if ($this->config->countPartnerChainsToTotal && isset($propValue->collectionFamilies) && is_iterable($propValue->collectionFamilies)) {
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
     * @param Collection $collection
     * @param mixed $individual
     * @return void
     */
    private function addIndividualToCollection(Collection $collection, $individual): void
    {
        if ($individual instanceof Individual) {
            $collection->add($individual);
        }
    }

    /**
     * Add a family to a collection, ignoring incomplete family-part entries.
     *
     * @param Collection $collection
     * @param mixed $family
     * @return void
     */
    private function addFamilyToCollection(Collection $collection, $family): void
    {
        if ($family instanceof Family) {
            $collection->add($family);
        }
    }

    /**
     * add all members of the extended family (individuals and their families) to the webtrees clippings cart
     *
     * @param Collection $individuals
     * @param Collection|null $families
     */
    public function addExtendedFamilyToClippingsCart(Collection $individuals, ?Collection $families = null): void
    {
        $cart_writer = new ClippingsCartWriter();

        $individuals->each(function($item, $key) use ($cart_writer) {
            if ($item instanceof Individual) {
                $cart_writer->addIndividualToCart($item);
            }
        });

        if ($families) {
            $families->each(function($item, $key) use ($cart_writer) {
                if ($item instanceof Family) {
                    $cart_writer->addFamilyToCart($item);
                }
            });
        }
    }
}
