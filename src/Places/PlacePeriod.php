<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Date\GregorianDate;
use Fisharebest\Webtrees\Registry;

/** Finite intervals only: an unknown/open event date never silently means today. */
final class PlacePeriod
{
    /** @return array{int,int}|null */
    public static function event(string $value): array|null
    {
        $date = new Date($value);
        if (!$date->isOK() || preg_match('/^(BEF|AFT|TO) /', $value)
            || (str_starts_with($value, 'FROM ') && !str_contains($value, ' TO '))) {
            return null;
        }
        return [$date->minimumJulianDay(), $date->maximumJulianDay()];
    }

    /** @return array{int,int} */
    public static function today(): array
    {
        if (method_exists(Registry::timestampFactory(), 'todayJulianDay')) {
            $day = Registry::timestampFactory()->todayJulianDay();
            return [$day, $day];
        }
        $date = new Date(strtoupper(Registry::timestampFactory()->now()->format('j M Y')));
        return [$date->minimumJulianDay(), $date->maximumJulianDay()];
    }

    /** @param array{int,int} $period */
    public static function label(array $period): string
    {
        $from = self::displayDay($period[0]);
        $to = self::displayDay($period[1]);
        return $from === $to ? $from : $from . ' – ' . $to;
    }

    private static function displayDay(int $day): string
    {
        $date = new GregorianDate($day);
        $months = ['', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
        $gedcom = $date->day() . ' ' . $months[$date->month()] . ' ' . $date->year();
        return html_entity_decode(strip_tags((new Date($gedcom))->display()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
