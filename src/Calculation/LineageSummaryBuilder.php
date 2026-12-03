<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageRow;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageSummary;

/** Combine generation rows and identify oldest individuals. */
final class LineageSummaryBuilder
{
    public function __construct(
        private readonly IndividualStatistics $individualStatistics,
    ) {
    }

    /**
     * @param array<int,LineageRow> $rows
     * @return LineageSummary
     */
    public function lineageSummary(array $rows): LineageSummary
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
            $lifespan = $this->individualStatistics->individualLifespan($individual);
            if ($lifespan !== null) {
                $lifespans[] = $lifespan;
            }
        }

        return new LineageSummary(
            $rows,
            $this->individualStatistics->averageRounded($generationLengths),
            $this->individualStatistics->averageRounded($lifespans),
            $this->individualStatistics->oldestIndividuals($individuals),
            $this->individualStatistics->oldestIndividuals($individuals, 'M'),
            $this->individualStatistics->oldestIndividuals($individuals, 'F')
        );
    }

    /**
     * @param array<int,LineageRow> $ancestorRows
     * @param array<int,LineageRow> $descendantRows
     * @return LineageSummary
     */
    public function combinedLineageSummary(array $ancestorRows, array $descendantRows): LineageSummary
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
            $lifespan = $this->individualStatistics->individualLifespan($individual);
            if ($lifespan !== null) {
                $lifespans[] = $lifespan;
            }
        }

        return new LineageSummary(
            [],
            $this->individualStatistics->averageRounded($generationLengths),
            $this->individualStatistics->averageRounded($lifespans),
            $this->individualStatistics->oldestIndividuals($individuals),
            $this->individualStatistics->oldestIndividuals($individuals, 'M'),
            $this->individualStatistics->oldestIndividuals($individuals, 'F')
        );
    }
}
