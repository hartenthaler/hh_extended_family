<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyProband;

/** Wire the calculation services without exposing them to the view model. */
final class CalculationFactory
{
    public static function summary(ExtendedFamilyProband $proband, FamilyRecords $records): SummaryBuilder
    {
        return new SummaryBuilder(
            self::degrees($proband, $records),
            $records,
            new FamilyRoleLoopDetector($records, new FamilyRoleLoopGraph(), new FamilyRoleLoopSearch()),
            self::lineage($proband),
            new SummaryStatisticsBuilder(),
        );
    }

    private static function degrees(ExtendedFamilyProband $proband, FamilyRecords $records): DegreeCalculator
    {
        return new DegreeCalculator($proband, new DegreeGraph(), new DegreeLabels(), new DegreePaths(), $records);
    }

    private static function lineage(ExtendedFamilyProband $proband): LineageStatisticsBuilder
    {
        $links = new BiologicalFamilyLinks();
        $individuals = new IndividualStatistics($links);
        return new LineageStatisticsBuilder(
            $proband,
            new LineageImplexCalculator($proband, $links),
            new LineageMembers(),
            new LineageRowBuilder($individuals),
            new LineageSummaryBuilder($individuals),
        );
    }
}
