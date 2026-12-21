<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily;

/**
 * Runtime configuration assembled from module and tree preferences.
 */
class ExtendedFamilyConfig
{
    /**
     * @param array<int,string> $filterOptions
     * @param array<string,object> $shownFamilyParts
     * @param array<string,array<string,mixed>> $familyPartParameters
     * @param array<int,string> $summaryLineageColumns
     */
    public function __construct(
        public bool $showFilterOptions,
        public array $filterOptions,
        public bool $showSummary,
        public bool $showSummaryStatistics,
        public array $summaryLineageColumns,
        public string $showEmptyBlock,
        public bool $countPartnerChainsToTotal,
        public bool $showPrintButton,
        public bool $showShortName,
        public bool $showLabels,
        public bool $showSosaNumbers,
        public bool $showDegreeLabels,
        public bool $showDegreeTable,
        public bool $showRelationshipToProband,
        public bool $useCompactDesign,
        public bool $useClippingsCart,
        public array $shownFamilyParts,
        public bool $showParameters,
        public array $familyPartParameters,
        public string $stepParentConcept,
        public int $placeFormat,
        public PlaceDisplayConfig $placeDisplay,
        public bool $showLastOccupation,
        public bool $showLastResidence,
        public bool $useBaptismAsBirthFallback,
        public string $baptismFallbackPriority,
        public bool $showThumbnail,
        public int $sizeThumbnailW,
        public int $sizeThumbnailH,
        public bool $familyPartSelectionActive = false,
        public array $selectedFamilyParts = [],
        public bool $showGenerationTimeline = true,
        public bool $showFamilyEvents = true,
        public bool $showBloodRelationships = true,
        public bool $showDnaSupport = true,
        public bool $showRelationshipCoefficients = true,
        public string $relationshipCoefficientDisplay = 'always',
    ) {
    }
}
