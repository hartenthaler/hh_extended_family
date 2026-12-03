<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageRow;

/** Calculate one row of direct-line generation statistics. */
final class LineageRowBuilder
{
    public function __construct(
        private readonly IndividualStatistics $individualStatistics,
    ) {
    }

    /**
     * @param int $generation
     * @param string $relation
     * @param array<int,Individual> $individuals
     * @param array<int,Individual> $biologicalIndividuals
     * @return LineageRow
     */
    public function lineageRow(int $generation, string $relation, array $individuals, array $biologicalIndividuals):
        LineageRow
    {
        $birthYears = [];
        $marriageAges = [];
        $lifespans = [];
        $childrenCounts = [];

        foreach ($individuals as $individual) {
            $birthYear = $this->individualStatistics->individualBirthYear($individual);
            if ($birthYear !== null) {
                $birthYears[] = $birthYear;
            }

            $marriageAge = $this->individualStatistics->individualFirstMarriageAge($individual);
            if ($marriageAge !== null) {
                $marriageAges[] = $marriageAge;
            }

            $lifespan = $this->individualStatistics->individualLifespan($individual);
            if ($lifespan !== null) {
                $lifespans[] = $lifespan;
            }
        }

        foreach ($biologicalIndividuals as $individual) {
            $childrenCounts[] = $this->individualStatistics->biologicalChildrenCount($individual);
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
            count(array_filter($biologicalIndividuals, fn (Individual $individual): bool =>
                $this->individualStatistics->individualBirthYear($individual) !== null)),
            $birthYears === [] ? null : min($birthYears),
            $birthYears === [] ? null : max($birthYears),
            $this->individualStatistics->averageRounded($birthYears),
            $this->individualStatistics->averageRounded($marriageAges),
            null,
            $this->individualStatistics->averageRounded($lifespans),
            $this->individualStatistics->averageToOneDecimal($childrenCounts)
        );
    }
}
