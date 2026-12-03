<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyFilterResult;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyProband;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Attach Degree data and shells to one filtered family result. */
final class DegreeCalculator
{
    public function __construct(
        private readonly ExtendedFamilyProband $proband,
        private readonly DegreeGraph $degreeGraph,
        private readonly DegreeLabels $degreeLabels,
        private readonly DegreePaths $degreePaths,
        private readonly FamilyRecords $familyRecords,
    ) {
    }

    /**
     * Add WikiTree-style Degree distances without changing family-part selection.
     * Parent, child, partner, and sibling links each count as one step.
     */
    public function addDegreeData(ExtendedFamilyFilterResult $extendedFamily): void
    {
        $sourceIndividuals = $this->degreeSourceIndividuals($extendedFamily);
        $individuals = $this->degreeGraph->degreeIndividuals($sourceIndividuals);
        $members = $this->familyRecords->extendedFamilyMemberIndividuals($extendedFamily);
        $graph = $this->degreeGraph->degreeGraph($individuals, $sourceIndividuals);
        $start = $this->proband->indi->xref();
        $shortest = $this->degreePaths->degreeShortestDistances($graph, $start);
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
            $paths = $this->degreePaths->degreePaths($graph, $start, $xref);
            $degreeData[$xref] = [
                'degrees' => array_map(static fn (array $path): int => count($path) - 1, $paths),
                'paths' => array_map(fn (array $path): string => $this->degreeLabels->degreePathLabel($path, $graph,
                    $individuals), $paths),
            ];
        }

        foreach ($this->familyRecords->collectGroupEntries($extendedFamily) as $entry) {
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
                $pathA = $this->degreeLabels->degreePathSortKey($degreeData[$a->xref()] ?? null, (int) $degree);
                $pathB = $this->degreeLabels->degreePathSortKey($degreeData[$b->xref()] ?? null, (int) $degree);
                $comparison = strcasecmp($pathA, $pathB);
                if ($comparison !== 0) {
                    return $comparison;
                }

                $birthA = $a->getBirthDate();
                $birthB = $b->getBirthDate();
                $julianA = $birthA->isOK() ? $birthA->minimumJulianDay() : PHP_INT_MAX;
                $julianB = $birthB->isOK() ? $birthB->minimumJulianDay() : PHP_INT_MAX;

                return $julianA <=> $julianB ?: strcasecmp(strip_tags(ExtendedFamilySupport::individualName($a)),
                    strip_tags(ExtendedFamilySupport::individualName($b)));
            });
            $extendedFamily->efp->summary->degrees[$degree] = ['count' => count($people), 'individuals' =>
                array_values($people)];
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

        foreach ($this->familyRecords->collectGroupEntries($extendedFamily) as $entry) {
            $individuals[$entry->individual->xref()] = $entry->individual;

            foreach ($entry->referencePersons as $referencePerson) {
                if ($referencePerson instanceof Individual) {
                    $individuals[$referencePerson->xref()] = $referencePerson;
                }
            }
        }

        if (isset($extendedFamily->efp->partner_chains->collectionIndividuals) &&
            is_iterable($extendedFamily->efp->partner_chains->collectionIndividuals)) {
            foreach ($extendedFamily->efp->partner_chains->collectionIndividuals as $individual) {
                if ($individual instanceof Individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        ksort($individuals);

        return $individuals;
    }
}
