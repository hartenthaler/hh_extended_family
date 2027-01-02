<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\FamilyPartLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks;

/** Compose the summary narrative independently of its HTML layout. */
final class SummaryTextPresenter
{
    public function __construct(private readonly SummaryValueFormatter $formatter = new SummaryValueFormatter())
    {
    }

    /** @return array<int,string> */
    public function sentences(object $extfam_obj, object $filterObj, ?int $coveredGenerationCount): array
    {
        $summary = $filterObj->efp->summary;
        $statistics = $summary->statistics ?? null;
        $lineageStatistics = $summary->lineageStatistics ?? null;
        $familyRoleLoops = $summary->familyRoleLoops ?? null;
        $showStatistics = $extfam_obj->config->showSummaryStatistics && $statistics !== null;
        $sentences = array_merge($this->membershipSentences($extfam_obj, $filterObj),
            $this->disprovenParentageSentences($summary));
        if ($familyRoleLoops?->hasAny()) {
            $sentences[] = I18N::plural(
                'One family role loop was detected in the extended family.',
                '%s family role loops were detected in the extended family.',
                $familyRoleLoops->count(),
                I18N::number($familyRoleLoops->count())
            );
        }
        if ($showStatistics) {
            $sentences = array_merge($sentences, $this->implexSentences($lineageStatistics));
        }
        if ($coveredGenerationCount !== null) {
            $sentences[] = I18N::translate(
                'The selected direct line covers a span of %s.',
                I18N::plural('%s generation', '%s generations',
                    $coveredGenerationCount, I18N::number($coveredGenerationCount))
            );
        }
        if ($showStatistics) {
            $sentences = array_merge($sentences, $this->statisticsSentences($statistics),
                $this->combinedLineageSentences($lineageStatistics));
        }
        if ($extfam_obj->config->showEmptyBlock == 1) {
            $sentences = array_merge($sentences, $this->emptyFamilySentences($extfam_obj, $filterObj));
        }
        return $sentences;
    }

    /** Also used independently when the normal summary is disabled.
     *  @return list<string>
     */
    public function disprovenParentageSentences(object $summary): array
    {
        $sentences = [];
        foreach ($summary->disprovenParentage ?? [] as $link) {
            $sentences[] = I18N::translate(
                'The recorded parent–child link between %1$s and family %2$s is disproven.',
                RecordLinks::individualLink($link['child']),
                RecordLinks::recordLink($link['family'])
            );
        }
        return $sentences;
    }

    private function membershipSentences(object $extfam_obj, object $filterObj): array
    {
        $partnerChainsCount = $filterObj->efp->partner_chains->counts->allCount ?? 0;
        $showPartnerChainsNotCounted = !$extfam_obj->config->countPartnerChainsToTotal && $partnerChainsCount > 1;
        $summarySentences = [];
        $summarySentence = rtrim(I18N::plural(
            'The extended family has only %1$s as a member.',
            'The extended family of %1$s has %2$d members (including %3$s).',
            $filterObj->efp->summary->allCountUnique,
            $extfam_obj->proband->niceName->forFamilyOf,
            $filterObj->efp->summary->allCountUnique,
            $extfam_obj->proband->niceName->name
        ), '.');
        if ($showPartnerChainsNotCounted) {
            $summarySentence .= ' ' . I18N::translate('(additional members of the partner network are not counted)');
        }
        $summarySentences[] = $summarySentence . '.';

        if ($filterObj->efp->summary->allCountUnique - 1 < $filterObj->efp->summary->allCount) {
            $summarySentences[] =
                I18N::translate('Some of them are member in more than one part of the extended family.');
        }
        return $summarySentences;
    }

    private function implexSentences(?object $lineageStatistics): array
    {
        $summarySentences = [];
        $implex = $lineageStatistics?->implex ?? null;
        if ($implex?->hasAncestors) {
            $summarySentences[] = I18N::translate('Ancestor implex: %s.',
                $this->formatter->formatImplexPeople($implex->ancestors));
        }
        if ($implex?->hasDescendants) {
            $summarySentences[] = I18N::translate('Descendant implex: %s.',
                $this->formatter->formatImplexPeople($implex->descendants));
        }
        if ($implex !== null && !$implex->hasAny) {
            $summarySentences[] = I18N::translate(
                'No ancestor or descendant implex was detected in the selected direct-line generations.'
            );
        }
        return $summarySentences;
    }

    private function statisticsSentences(object $statistics): array
    {
        $summarySentences = [];
        if ($statistics->dateRange->show) {
            $summarySentences[] = FamilyPartLabels::translateKnownDateRange($statistics->dateRange->startDate,
                $statistics->dateRange->startDateType, $statistics->dateRange->endDate,
                $statistics->dateRange->endDateType);
        }

        if ($statistics->living->show) {
            $summarySentences[] = I18N::translate(
                'Living members: %1$s (%2$s); deceased members: %3$s (%4$s).',
                I18N::number($statistics->living->livingCount),
                I18N::percentage($statistics->living->livingPercent),
                I18N::number($statistics->living->deceasedCount),
                I18N::percentage($statistics->living->deceasedPercent)
            );
        }

        if ($statistics->sex->show) {
            $summarySentences[] = $this->sexDistribution($statistics->sex);
        }
        return $summarySentences;
    }

    private function sexDistribution(object $sex): string
    {
        return $sex->otherSexCount > 0
            ? I18N::translate(
                'Gender distribution: %1$s male (%2$s), %3$s female (%4$s), %5$s other or unknown (%6$s).',
                I18N::number($sex->maleCount),
                I18N::percentage($sex->malePercent),
                I18N::number($sex->femaleCount),
                I18N::percentage($sex->femalePercent),
                I18N::number($sex->otherSexCount),
                I18N::percentage($sex->otherSexPercent)
            )
            : I18N::translate(
                'Gender distribution: %1$s male (%2$s), %3$s female (%4$s).',
                I18N::number($sex->maleCount),
                I18N::percentage($sex->malePercent),
                I18N::number($sex->femaleCount),
                I18N::percentage($sex->femalePercent)
            );
    }

    private function combinedLineageSentences(?object $lineageStatistics): array
    {
        $summarySentences = [];
        $combinedLineage = $lineageStatistics?->combined ?? null;
        if ($combinedLineage === null) {
            return [];
        }
        if ($combinedLineage->averageGenerationLength !== null) {
            $summarySentences[] = I18N::translate('Average generation length: %s years.',
                $this->formatter->formatStatValue($combinedLineage->averageGenerationLength));
        }
        if ($combinedLineage->averageLifespan !== null) {
            $summarySentences[] = I18N::translate('Average lifespan: %s years.',
                $this->formatter->formatStatValue($combinedLineage->averageLifespan));
        }
        if ($combinedLineage->oldest !== null && !$this->formatter->sameOldestPeople($combinedLineage->oldest,
            $combinedLineage->oldestMale) && !$this->formatter->sameOldestPeople($combinedLineage->oldest,
            $combinedLineage->oldestFemale)) {
            $summarySentences[] = I18N::translate('Oldest person: %s.',
                $this->formatter->formatOldest($combinedLineage->oldest));
        }
        if ($combinedLineage->oldestMale !== null) {
            $summarySentences[] = I18N::translate('Oldest male person: %s.',
                $this->formatter->formatOldest($combinedLineage->oldestMale));
        }
        if ($combinedLineage->oldestFemale !== null) {
            $summarySentences[] = I18N::translate('Oldest female person: %s.',
                $this->formatter->formatOldest($combinedLineage->oldestFemale));
        }
        return $summarySentences;
    }

    private function emptyFamilySentences(object $extfam_obj, object $filterObj): array
    {
        $emptyFamilyParts = array_map(
            static fn (string $familyPart): string => method_exists(ExtendedFamilySupport::class,
                'translateFamilyPartSentenceObject')
                ? FamilyPartLabels::translateFamilyPartSentenceObject($familyPart)
                : FamilyPartLabels::translateFamilyPart($familyPart),
            $filterObj->efp->summary->summaryMessageEmptyBlocks
        );
        $summarySentences = [];
        if ($emptyFamilyParts !== []) {
            if (count($emptyFamilyParts) == 1) {
                $summarySentences[] = I18N::translate('%s has no %s recorded.',
                    $extfam_obj->proband->niceName->name, $emptyFamilyParts[0]);
            } else {
                $lastEmptyFamilyPart = array_pop($emptyFamilyParts);
                $otherEmptyFamilyParts = implode(', ', $emptyFamilyParts);
                $summarySentences[] = I18N::translate('%s has no %s, and no %s recorded.',
                    $extfam_obj->proband->niceName->name, $otherEmptyFamilyParts, $lastEmptyFamilyPart);
            }
        }
        return $summarySentences;
    }
}
