<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

/** Classify the documented connection without reading any record data. */
final class RelationshipHistory
{
    public function evaluate(array $events, array $children, bool $hasChildren): RelationshipStatus
    {
        $timeline = new EventTimeline($events);
        $kind = $this->kind($timeline, $hasChildren);
        [$kind, $outcome] = $kind === 'marriage'
            ? $this->marriage($timeline) : $this->nonMarital($timeline, $kind);
        return new RelationshipStatus($kind, $outcome, $children, $events);
    }

    private function kind(EventTimeline $timeline, bool $hasChildren): string
    {
        if ($timeline->of('MARR', 'DIV', 'ANUL') !== []) {
            return 'marriage';
        }
        if ($timeline->of('ENGA') !== []) {
            return 'engagement';
        }
        if ($timeline->of('NONMARITAL', 'NEVER') !== []) {
            return 'partnership';
        }
        return $hasChildren ? 'parents' : 'unknown';
    }

    private function nonMarital(EventTimeline $timeline, string $kind): array
    {
        $starts = $timeline->of('NONMARITAL', 'NEVER');
        return EventTimeline::anyBefore($starts, $timeline->of('PARTNERSHIP_END'))
            ? ['partnership', 'ended'] : [$kind, ''];
    }

    private function marriage(EventTimeline $timeline): array
    {
        $marriages = $timeline->of('MARR');
        // Preserve the established DIV-before-ANUL order for equal evidence.
        $ends = array_merge($timeline->of('DIV'), $timeline->of('ANUL'));
        if ($timeline->of('NEVER') !== []) {
            return ['unclear', ''];
        }
        if (EventTimeline::anyBefore($timeline->of('DEAT'), array_merge($marriages, $ends))) {
            return ['marriage', 'unclear'];
        }
        if ($this->hasUnexplainedNonMaritalEvidence($timeline, $marriages, $ends)) {
            return ['unclear', ''];
        }
        $ending = (new MarriageEnding())->resolve($marriages, $ends);
        if ($ending['outcome'] !== null) {
            return ['marriage', $ending['outcome']];
        }
        return ['marriage', $this->remainingMarriageOutcome($timeline, $ending)];
    }

    private function hasUnexplainedNonMaritalEvidence(EventTimeline $timeline, array $marriages, array $ends): bool
    {
        foreach ($timeline->of('NONMARITAL') as $nonmarital) {
            if ($marriages === []) {
                return true;
            }
            $beforeMarriage = EventTimeline::anyBefore([$nonmarital], $marriages);
            $afterEnding = EventTimeline::anyBefore($ends, [$nonmarital]);
            if (!$beforeMarriage && !$afterEnding) {
                return true;
            }
        }
        return false;
    }

    private function remainingMarriageOutcome(EventTimeline $timeline, array $ending): string
    {
        foreach ($timeline->of('DEAT') as $death) {
            if (EventTimeline::afterAll($death, $ending['marriages'], true)) {
                return 'death';
            }
        }
        return $this->pendingMarriageOutcome($timeline, $ending)
            ?? ($ending['remarried'] ? 'remarried' : '');
    }

    private function pendingMarriageOutcome(EventTimeline $timeline, array $ending): ?string
    {
        foreach (['DIVF' => 'divorce-filed', '_SEPR' => 'separated'] as $type => $outcome) {
            foreach ($timeline->of($type) as $event) {
                if ($this->belongsToRemainingMarriage($event, $ending)) {
                    return $outcome;
                }
            }
        }
        return null;
    }

    private function belongsToRemainingMarriage(array $event, array $ending): bool
    {
        $marriages = $ending['marriages'];
        if (EventTimeline::afterAll($event, $marriages)) {
            return true;
        }
        if ($ending['latest'] !== null || count($marriages) !== 1) {
            return false;
        }
        return $marriages[0]['min'] === null || $event['min'] === null;
    }
}
