<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

/** Attach all summary and Degree calculations to one filtered result. */
final class SummaryBuilder
{
    public function __construct(
        private readonly DegreeCalculator $degreeCalculator,
        private readonly FamilyRecords $familyRecords,
        private readonly FamilyRoleLoopDetector $familyRoleLoopDetector,
        private readonly LineageStatisticsBuilder $lineageStatisticsBuilder,
        private readonly SummaryStatisticsBuilder $summaryStatisticsBuilder,
    ) {
    }

    /**
     * Add all precomputed summary data used by the summary partial.
     *
     * @param object $extendedFamily
     * @return void
     */
    public function addSummaryData(object $extendedFamily): void
    {
        $individuals = $this->familyRecords->collectAllIndividuals($extendedFamily);

        $extendedFamily->efp->summary->summaryMessageEmptyBlocks = $this->summaryMessageEmptyBlocks($extendedFamily);
        $extendedFamily->efp->summary->allCountUnique = $individuals->count();
        $extendedFamily->efp->summary->disprovenParentage = (new DisprovenParentage())->links(
            $this->familyRecords->collectDisplayedIndividuals($extendedFamily));
        $extendedFamily->efp->summary->statistics = $this->summaryStatisticsBuilder->summaryStatistics($individuals);
        $extendedFamily->efp->summary->lineageStatistics =
            $this->lineageStatisticsBuilder->lineageStatistics($extendedFamily);
        $extendedFamily->efp->summary->familyRoleLoops =
            $this->familyRoleLoopDetector->familyRoleLoopSummary($extendedFamily);
        $this->degreeCalculator->addDegreeData($extendedFamily);
    }

    /**
     * generate list of empty family parts (blocks) (needed for showEmptyBlock == 1)
     *
     * @param object $extendedFamily
     * @return array<int,string>
     */
    private function summaryMessageEmptyBlocks(object $extendedFamily): array
    {
        $emptyBlocks = [];
        foreach ($extendedFamily->efp as $propName => $propValue) {
            if ($propName !== 'summary' &&
                $extendedFamily->efp->$propName->counts->allCount === 0) {
                $emptyBlocks[] = $propName;
            }
        }
        return $emptyBlocks;
    }
}
