<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\PedigreeCoefficientResult;

final class CoefficientFormatter
{
    public static function percentage(float $value): string
    {
        if ($value > 0 && $value < 0.00001) {
            return '< ' . I18N::percentage(0.00001, 3);
        }
        $precision = $value > 0 ? max(0, 2 - (int) floor(log10($value * 100))) : 0;
        return I18N::percentage($value, $precision);
    }

    public static function explanation(): string
    {
        return I18N::translate('Calculated from the recorded biological parent links available to you. Additional or corrected ancestry can change this value. This is not measured DNA sharing.');
    }

    public static function description(PedigreeCoefficientResult $result): string
    {
        if ($result->status !== 'complete') {
            return self::reason($result->status);
        }
        return I18N::translate('Coefficient of relationship (Wright)') . ': '
            . self::percentage($result->relationship) . '; '
            . I18N::translate('Kinship coefficient') . ': ' . self::percentage($result->kinship) . '; '
            . I18N::translate('Inbreeding coefficient of the proband') . ': '
            . self::percentage($result->inbreedingProband) . '; '
            . I18N::translate('Inbreeding coefficient of this person') . ': '
            . self::percentage($result->inbreedingPerson) . '. ' . self::explanation();
    }

    public static function reason(string $status): string
    {
        return match ($status) {
            'cyclic_parentage' => I18N::translate('The recorded ancestry contains a cycle. No coefficient is shown for affected people.'),
            'incomplete_parentage' => I18N::translate('The biological parentage is ambiguous or contradictory. No coefficient is shown.'),
            'ancestry_limit' => I18N::translate('The ancestry search reached a work limit. No partial coefficient is shown.'),
            'pair_limit', 'time_limit', 'memory_limit', 'calculation_limit' =>
                I18N::translate('The calculation reached a work limit. No partial coefficient is shown.'),
            default => I18N::translate('No coefficient could be calculated from the available pedigree.'),
        };
    }
}
