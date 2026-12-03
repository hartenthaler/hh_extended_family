<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use Hartenthaler\Webtrees\Module\ExtendedFamily\OldestIndividuals;

/** Calculate individual values and aggregate numeric measures. */
final class IndividualStatistics
{
    public function __construct(
        private readonly BiologicalFamilyLinks $biologicalFamilyLinks,
    ) {
    }

    /**
     * @param Individual $individual
     * @return int|null
     */
    public function individualBirthYear(Individual $individual): ?int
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
    public function individualLifespan(Individual $individual): ?int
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
    public function individualFirstMarriageAge(Individual $individual): ?int
    {
        $birthDate = $individual->getBirthDate();

        if (!$birthDate->isOK()) {
            return null;
        }

        $marriageJulianDay = null;
        foreach ($individual->spouseFamilies() as $family) {
            $marriageDate = $family->getMarriageDate();

            if ($marriageDate->isOK() && ($marriageJulianDay === null || $marriageDate->julianDay() <
                $marriageJulianDay)) {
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
    public function biologicalChildrenCount(Individual $individual): int
    {
        return count($this->biologicalFamilyLinks->biologicalChildren($individual));
    }

    /**
     * @param array<int,int> $values
     * @return int|null
     */
    public function averageRounded(array $values): ?int
    {
        if ($values === []) {
            return null;
        }

        return (int) round(array_sum($values) / count($values));
    }

    /**
     * @param array<int,int|float> $values
     */
    public function averageToOneDecimal(array $values): ?float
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
    public function oldestIndividuals(array $individuals, ?string $sex = null): ?OldestIndividuals
    {
        $oldest = [];
        $oldestAge = null;

        foreach ($individuals as $individual) {
            if ($sex !== null && WebtreesCompatibility::sexValue($individual) !== $sex) {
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
}
