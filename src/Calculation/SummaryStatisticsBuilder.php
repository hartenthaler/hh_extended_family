<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use Illuminate\Support\Collection;
use Fisharebest\Collection\Collection as ModernCollection;
use Hartenthaler\Webtrees\Module\ExtendedFamily\DateRangeStatistics;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LivingStatistics;
use Hartenthaler\Webtrees\Module\ExtendedFamily\SexStatistics;
use Hartenthaler\Webtrees\Module\ExtendedFamily\SummaryStatistics;

/** Calculate the overall sex, living/deceased and date-range summary. */
final class SummaryStatisticsBuilder
{
    /**
     * Calculate optional summary statistics for the unique individuals currently shown.
     *
     * @param Collection<int,Individual> $individuals
     * @return SummaryStatistics
     */
    public function summaryStatistics(Collection|ModernCollection $individuals): SummaryStatistics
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

            if (WebtreesCompatibility::sexValue($individual) === 'M') {
                $maleCount++;
            } elseif (WebtreesCompatibility::sexValue($individual) === 'F') {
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

        $sexCategoriesShown = count(array_filter([$maleCount, $femaleCount, $otherSexCount], static fn (int $count):
            bool => $count > 0));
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
            $earliestBirthDate !== null && $dateRangeEndJulianDay > 0 && $earliestBirthJulianDay <
                $dateRangeEndJulianDay,
            $earliestBirthDate?->display(),
            $earliestBirthDate instanceof Date ? $this->summaryDateType($earliestBirthDate) : null,
            $livingCount > 0 ? null : $latestDeathDate?->display(),
            $livingCount > 0 ? 'today' : ($latestDeathDate instanceof Date ?
                $this->summaryDateType($latestDeathDate) : null),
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
}
