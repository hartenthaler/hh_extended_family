<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

/** Resolve divorce/annulment and identify a subsequent marriage phase. */
final class MarriageEnding
{
    /** @return array{outcome:?string,marriages:array,remarried:bool,latest:?array} */
    public function resolve(array $marriages, array $ends): array
    {
        $latest = EventTimeline::latest($ends);
        $result = ['outcome' => null, 'marriages' => $marriages, 'remarried' => false, 'latest' => $latest];
        if ($ends === []) {
            return $result;
        }
        if ($latest === null) {
            return array_replace($result, ['outcome' => 'unclear']);
        }
        $later = array_values(array_filter(
            $marriages,
            static fn (array $marriage): bool => EventTimeline::before($latest, $marriage)
        ));
        if ($this->hasAmbiguousPhases($marriages, $ends, $latest)) {
            return array_replace($result, ['outcome' => 'unclear']);
        }
        if ($later !== []) {
            return array_replace($result, ['marriages' => $later, 'remarried' => true]);
        }
        $outcome = $this->hasConflictingEndings($ends, $latest, $marriages)
            ? 'unclear' : ($latest['type'] === 'DIV' ? 'divorced' : 'annulled');
        return array_replace($result, ['outcome' => $outcome]);
    }

    private function hasAmbiguousPhases(array $marriages, array $ends, array $latest): bool
    {
        foreach ($marriages as $marriage) {
            if (EventTimeline::before($latest, $marriage) || EventTimeline::before($marriage, $latest)) {
                continue;
            }
            if (count($marriages) > 1 || count($ends) > 1) {
                return true;
            }
            if ($marriage['min'] !== null && $latest['min'] !== null) {
                return true;
            }
        }
        return false;
    }

    private function hasConflictingEndings(array $ends, array $latest, array $marriages): bool
    {
        foreach ($ends as $end) {
            if ($end['type'] === $latest['type']) {
                continue;
            }
            if (!EventTimeline::hasIntermediateMarriage($end, $latest, $marriages)) {
                return true;
            }
        }
        return false;
    }
}
