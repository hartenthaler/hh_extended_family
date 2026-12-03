<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyProband;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageRow;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageStatistics;

/** Assemble direct-line rows, summaries and implex information. */
final class LineageStatisticsBuilder
{
    public function __construct(
        private readonly ExtendedFamilyProband $proband,
        private readonly LineageImplexCalculator $lineageImplexCalculator,
        private readonly LineageMembers $lineageMembers,
        private readonly LineageRowBuilder $lineageRowBuilder,
        private readonly LineageSummaryBuilder $lineageSummaryBuilder,
    ) {
    }

    /**
     * Calculate ancestor and descendant statistics for selected direct-line family parts.
     *
     * @param object $extendedFamily
     * @return LineageStatistics
     */
    public function lineageStatistics(object $extendedFamily): LineageStatistics
    {
        $statistics = new LineageStatistics();

        $ancestorRows = $this->lineageRows($extendedFamily, 'ancestors');
        if (count($ancestorRows) > 1) {
            $statistics->ancestors = $this->lineageSummaryBuilder->lineageSummary($ancestorRows);
        }

        $descendantRows = $this->lineageRows($extendedFamily, 'descendants');
        if (count($descendantRows) > 1) {
            $statistics->descendants = $this->lineageSummaryBuilder->lineageSummary($descendantRows);
        }

        if ($statistics->ancestors !== null || $statistics->descendants !== null) {
            $statistics->combined = $this->lineageSummaryBuilder->combinedLineageSummary($ancestorRows,
                $descendantRows);
            $statistics->implex = $this->lineageImplexCalculator->lineageImplexSummary($ancestorRows, $descendantRows);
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
            $this->lineageRowBuilder->lineageRow(1, 'self', [$this->proband->indi], [$this->proband->indi]),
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

            $individuals = $this->lineageMembers->collectIndividualsFromFamilyPart($extendedFamily->efp->$familyPart);
            if (count($individuals) === 0) {
                continue;
            }

            $biologicalIndividuals = $this->lineageMembers->collectBiologicalIndividualsFromFamilyPart($familyPart,
                $extendedFamily->efp->$familyPart);
            $rows[] = $this->lineageRowBuilder->lineageRow($generation, $relation, $individuals,
                $biologicalIndividuals);
        }

        $this->addGenerationLengths($rows, $direction);

        return $rows;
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
}
