<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Format summary values and links while keeping translated messages literal. */
final class SummaryValueFormatter
{
    public function formatStatValue(mixed $value): string
    {
        return $value === null ? '-' : I18N::number((int) $value);
    }

    public function formatDecimalValue(mixed $value): string
    {
        return $value === null ? '-' : I18N::number((float) $value, 1);
    }

    public function formatYearValue(mixed $value): string
    {
        return $value === null ? '-' : (string) (int) $value;
    }

    public function formatGeneration(int $generation): string
    {
        if ($generation > 0) {
            return '+' . $generation;
        }

        return (string) $generation;
    }

    public function formatRelation(string $relation): string
    {
        return match ($relation) {
            'self' => I18N::translate('Self'),
            'parents' => I18N::translate('Parents'),
            'grandparents' => I18N::translate('Grandparents'),
            'great-grandparents' => I18N::translate('Great-grandparents'),
            'children' => I18N::translate('Children'),
            'grandchildren' => I18N::translate('Grandchildren'),
            'great-grandchildren' => I18N::translate('Great-grandchildren'),
            default => $relation,
        };
    }

    public function formatLivingDeceased(object $row): string
    {
        if ($row->totalCount <= 0) {
            return '-';
        }

        return I18N::number($row->livingCount) . ' / ' . I18N::number($row->deceasedCount);
    }

    public function formatOldest(?object $oldest): string
    {
        if ($oldest === null) {
            return '-';
        }

        $names = array_map(static fn ($individual): string => ExtendedFamilySupport::recordLink($individual),
            $oldest->individuals);

        return I18N::translate('%1$s, %2$s years old', implode(', ', $names), I18N::number($oldest->age));
    }

    public function sameOldestPeople(?object $oldestA, ?object $oldestB): bool
    {
        if ($oldestA === null || $oldestB === null || $oldestA->age !== $oldestB->age) {
            return false;
        }

        $xrefsA = array_map(static fn ($individual): string => $individual->xref(), $oldestA->individuals);
        $xrefsB = array_map(static fn ($individual): string => $individual->xref(), $oldestB->individuals);
        sort($xrefsA);
        sort($xrefsB);

        return $xrefsA === $xrefsB;
    }

    public function formatImplexPeople(array $implexPeople): string
    {
        if ($implexPeople === []) {
            return '';
        }

        $items = [];
        foreach (array_slice($implexPeople, 0, 3) as $implexPerson) {
            $items[] = I18N::translate(
                '%1$s (%2$s positions)',
                ExtendedFamilySupport::recordLink($implexPerson->individual),
                I18N::number($implexPerson->pathCount)
            );
        }

        if (count($implexPeople) > 3) {
            $items[] = I18N::translate('%s more', I18N::number(count($implexPeople) - 3));
        }

        return implode(', ', $items);
    }
}
