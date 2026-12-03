<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;

/** Prepare the row order, selected columns and generation span of the direct-line table. */
final class LineageTablePresenter
{
    private const DEFAULT_COLUMNS = [
        'relation',
        'living',
        'biological',
        'birth_range',
        'average_birth_year',
        'average_marriage_age',
        'generation_length',
        'average_lifespan',
        'average_children',
    ];

    public function __construct(private readonly SummaryValueFormatter $formatter = new SummaryValueFormatter())
    {
    }

    /** @return array<int,array{int,object}> */
    public function rows(?object $lineageStatistics): array
    {
        $ancestors = $lineageStatistics?->ancestors->rows ?? [];
        $descendants = $lineageStatistics?->descendants->rows ?? [];
        $lineageRows = [];
        foreach (array_reverse($ancestors) as $row) {
            if ($row->generation !== 1) {
                $lineageRows[] = [(int) $row->generation - 1, $row];
            }
        }
        $selfRow = $ancestors[0] ?? $descendants[0] ?? null;
        if ($selfRow !== null) {
            $lineageRows[] = [0, $selfRow];
        }
        foreach ($descendants as $row) {
            if ($row->generation !== 1) {
                $lineageRows[] = [1 - (int) $row->generation, $row];
            }
        }
        return $lineageRows;
    }

    /** @return array<string,array{label:string,value:callable}> */
    public function columns(?array $selectedColumns = null): array
    {
        $lineageColumnDefinitions = [
            'relation' => [
                'label' => I18N::translate('Relation'),
                'value' => fn ($displayGeneration, $row): string => $this->formatter->formatRelation($row->relation),
            ],
            'total' => [
                'label' => I18N::translate('Total profiles'),
                'value' => fn ($displayGeneration, $row): string => I18N::number($row->totalCount),
            ],
            'living' => [
                'label' => I18N::translate('Living / deceased'),
                'value' => fn ($displayGeneration, $row): string => $this->formatter->formatLivingDeceased($row),
            ],
            'biological' => [
                'label' => I18N::translate('Biological'),
                'value' => fn ($displayGeneration, $row): string => I18N::number($row->biologicalCount),
            ],
            'birth_range' => [
                'label' => I18N::translate('Earliest / latest birth year'),
                'value' => fn ($displayGeneration, $row): string =>
                    $this->formatter->formatYearValue($row->earliestBirthYear) . ' / ' .
                    $this->formatter->formatYearValue($row->latestBirthYear),
            ],
            'average_birth_year' => [
                'label' => I18N::translate('Average birth year'),
                'value' => fn ($displayGeneration, $row): string =>
                    $this->formatter->formatYearValue($row->averageBirthYear),
            ],
            'average_marriage_age' => [
                'label' => I18N::translate('Average marriage age'),
                'value' => fn ($displayGeneration, $row): string =>
                    $this->formatter->formatStatValue($row->averageMarriageAge),
            ],
            'generation_length' => [
                'label' => I18N::translate('Generation length'),
                'value' => fn ($displayGeneration, $row): string =>
                    $this->formatter->formatStatValue($row->generationLength),
            ],
            'average_lifespan' => [
                'label' => I18N::translate('Average lifespan'),
                'value' => fn ($displayGeneration, $row): string =>
                    $this->formatter->formatStatValue($row->averageLifespan),
            ],
            'average_children' => [
                'label' => I18N::translate('Average children'),
                'value' => fn ($displayGeneration, $row): string =>
                    $this->formatter->formatDecimalValue($row->averageChildren),
            ],
        ];
        return array_intersect_key($lineageColumnDefinitions, array_flip($selectedColumns ?? self::DEFAULT_COLUMNS));
    }

    public function coveredGenerationCount(array $lineageRows): ?int
    {
        if ($lineageRows === []) {
            return null;
        }
        $generations = [0, ...array_column($lineageRows, 0)];
        return max($generations) - min($generations) + 1;
    }
}
