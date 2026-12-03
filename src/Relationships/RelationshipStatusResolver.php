<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

/** Evidence-based display only: does not decide membership of family parts. */
final class RelationshipStatusResolver
{
    public function resolve(Family $family): RelationshipStatus
    {
        if (!$family->canShow()) {
            return new RelationshipStatus();
        }
        $events = [];
        $zero = false;
        $positive = false;
        foreach ($family->facts() as $fact) {
            $tag = substr($fact->tag(), 4);
            $value = strtoupper(trim($fact->value()));
            if ($tag === 'NCHI' && preg_match('/^\d+$/D', $value)) {
                $zero = $zero || (int) $value === 0;
                $positive = $positive || (int) $value > 0;
            }
            $type = match ($tag) {
                'MARR', 'DIV', 'ANUL', 'ENGA', 'DIVF', '_SEPR' => $tag,
                '_NMR' => 'NONMARITAL',
                '_STAT' => match ($value) {
                    'NOT MARRIED' => 'NONMARITAL',
                    'NEVER MARRIED' => 'NEVER',
                    'PARTNERSHIP ENDED' => 'PARTNERSHIP_END',
                    default => '', // Free text is not a machine-readable status.
                },
                'NO' => $value === 'MARR' ? 'NONMARITAL' : '',
                default => '',
            };
            // Explicitly negated events do not prove that the event happened.
            if ($type !== '' && !in_array($value, ['N', 'NO'], true)) {
                $events[] = $this->event($type, $fact);
            }
        }
        // Use visible spouse links and visible DEAT facts, never inferred death
        // dates or unfiltered spouse records (SHOW_PRIVATE_RELATIONSHIPS).
        foreach ($family->facts(['HUSB', 'WIFE']) as $link) {
            $spouse = Registry::individualFactory()->make(trim($link->value(), '@'), $family->tree());
            if ($spouse === null || !$spouse->canShow()) {
                continue;
            }
            foreach ($spouse->facts(['DEAT']) as $death) {
                if (!in_array(strtoupper(trim($death->value())), ['N', 'NO'], true)) {
                    $events[] = $this->event('DEAT', $death);
                }
            }
        }
        [$children, $hasChildren] = $this->children($family);
        if ($zero && !$positive && !$hasChildren) {
            $children[] = 'none';
        }
        return $this->evaluate($events, $children, $hasChildren || $positive);
    }

    /** @return array{type:string,min:?int,max:?int} */
    private function event(string $type, Fact $fact): array
    {
        $date = $fact->date();
        // ABT/CAL/EST do not provide rigorous bounds for ordering.
        $bounded = $date->isOK() && !preg_match('/\b(ABT|CAL|EST)\b/i', $fact->attribute('DATE'));
        return ['type' => $type, 'min' => $bounded ? $date->minimumJulianDay() : null, 'max' => $bounded ? $date->maximumJulianDay() : null];
    }

    /** Strict, non-overlapping date intervals; file order is never chronology. */
    private function before(array $a, array $b): bool
    {
        return $a['max'] !== null && $b['min'] !== null && $a['max'] < $b['min'];
    }

    /**
     * Public pure evaluator so every matrix row can be tested independently.
     * @param list<array{type:string,min:?int,max:?int}> $events
     * @param list<string> $children
     */
    public function evaluate(array $events, array $children = [], bool $hasChildren = false): RelationshipStatus
    {
        $of = static fn (string $type): array => array_values(array_filter($events, static fn (array $event): bool => $event['type'] === $type));
        $marriages = $of('MARR');
        $ends = array_merge($of('DIV'), $of('ANUL'));
        $kind = ($marriages !== [] || $ends !== []) ? 'marriage' : ($of('ENGA') !== [] ? 'engagement' : (array_merge($of('NONMARITAL'), $of('NEVER')) !== [] ? 'partnership' : ($hasChildren ? 'parents' : 'unknown')));
        $result = static fn (string $kind, string $outcome = ''): RelationshipStatus => new RelationshipStatus($kind, $outcome, $children, $events);
        if ($kind !== 'marriage') {
            foreach ($of('PARTNERSHIP_END') as $end) {
                foreach (array_merge($of('NONMARITAL'), $of('NEVER')) as $start) {
                    if ($this->before($start, $end)) {
                        return $result('partnership', 'ended');
                    }
                }
            }
            // Separation is not evidence that a non-marital partnership ended.
            return $result($kind);
        }
        if ($of('NEVER') !== []) {
            return $result('unclear');
        }
        foreach (array_merge($marriages, $ends) as $event) {
            foreach ($of('DEAT') as $death) {
                if ($this->before($death, $event)) {
                    return $result('marriage', 'unclear');
                }
            }
        }
        foreach ($of('NONMARITAL') as $nonmarital) {
            if ($marriages === []) {
                return $result('unclear');
            }
            $explained = false;
            foreach ($marriages as $marriage) {
                $explained = $explained || $this->before($nonmarital, $marriage);
            }
            foreach ($ends as $end) {
                $explained = $explained || $this->before($end, $nonmarital);
            }
            if (!$explained) {
                return $result('unclear');
            }
        }
        // Competing endings require a unique, strictly ordered latest ending.
        $latest = null;
        foreach ($ends as $candidate) {
            $laterThanAll = true;
            foreach ($ends as $other) {
                if ($candidate !== $other && !$this->before($other, $candidate)) {
                    $laterThanAll = false;
                }
            }
            if ($laterThanAll) {
                $latest = $candidate;
            }
        }
        if ($ends !== [] && $latest === null) {
            return $result('marriage', 'unclear');
        }
        $remarried = false;
        if ($latest !== null) {
            $later = [];
            $earlier = [];
            $unknown = [];
            foreach ($marriages as $marriage) {
                if ($this->before($latest, $marriage)) {
                    $later[] = $marriage;
                } elseif ($this->before($marriage, $latest)) {
                    $earlier[] = $marriage;
                } else {
                    $unknown[] = $marriage;
                }
            }
            // One undated marriage plus one divorce is a usable historical
            // statement; multiple possible phases must not be arbitrarily sorted.
            if ($unknown !== [] && (count($marriages) > 1 || count($ends) > 1 || ($unknown[0]['min'] !== null && $latest['min'] !== null))) {
                return $result('marriage', 'unclear');
            }
            if ($later === []) {
                // DIV and ANUL cannot both describe the same marriage ending.
                foreach ($ends as $end) {
                    if ($end['type'] !== $latest['type']) {
                        $separatePhase = false;
                        foreach ($marriages as $marriage) {
                            $separatePhase = $separatePhase || ($this->before($end, $marriage) && $this->before($marriage, $latest));
                        }
                        if (!$separatePhase) {
                            return $result('marriage', 'unclear');
                        }
                    }
                }
                return $result('marriage', $latest['type'] === 'DIV' ? 'divorced' : 'annulled');
            }
            $marriages = $later;
            $remarried = true;
        }
        foreach ($of('DEAT') as $death) {
            foreach ($marriages as $marriage) {
                if ($this->before($death, $marriage)) {
                    return $result('marriage', 'unclear');
                }
            }
        }
        foreach ($of('DEAT') as $death) {
            $afterAll = $marriages !== [];
            foreach ($marriages as $marriage) {
                // A visible DEAT establishes death even without a date. An
                // established marriage ends by that death unless a competing
                // ending/phase or contradictory dated evidence prevents it.
                // Known, overlapping date ranges still do not establish order.
                $afterAll = $afterAll && ($marriage['min'] === null || $death['min'] === null || $this->before($marriage, $death));
            }
            if ($afterAll) {
                return $result('marriage', 'death');
            }
        }
        foreach (['DIVF' => 'divorce-filed', '_SEPR' => 'separated'] as $type => $outcome) {
            foreach ($of($type) as $event) {
                $afterAll = $marriages !== [];
                foreach ($marriages as $marriage) {
                    $afterAll = $afterAll && $this->before($marriage, $event);
                }
                $undatedSingle = $latest === null && count($marriages) === 1
                    && ($marriages[0]['min'] === null || $event['min'] === null);
                if ($afterAll || $undatedSingle) {
                    return $result('marriage', $outcome);
                }
            }
        }
        return $result('marriage', $remarried ? 'remarried' : '');
    }

    /** @return array{list<string>,bool} */
    private function children(Family $family): array
    {
        $types = [];
        $hasChildren = false;
        $spouseLinks = $family->facts(['HUSB', 'WIFE']);
        $visibleParents = [];
        foreach ($spouseLinks as $link) {
            $parent = Registry::individualFactory()->make(trim($link->value(), '@'), $family->tree());
            if ($parent !== null && $parent->canShow()) {
                $visibleParents[$parent->xref()] = true;
            }
        }
        foreach ($family->facts(['CHIL']) as $link) {
            $child = Registry::individualFactory()->make(trim($link->value(), '@'), $family->tree());
            if ($child === null || !$child->canShow()) {
                continue;
            }
            $hasChildren = true;
            // A visible FAMC supplies PEDI when present. Hidden
            // linkage/adoption facts veto specific parentage, without reading
            // their contents or announcing that protected information exists.
            $safe = true;
            foreach ($child->facts(['FAMC', 'ADOP'], false, WebtreesCompatibility::hiddenAccessLevel()) as $fact) {
                $safe = $safe && $fact->canShow();
            }
            if (!$safe || count($spouseLinks) !== 2 || count($visibleParents) !== 2) {
                continue;
            }
            $parentage = [];
            $explicitParentage = false;
            foreach ($child->facts(['FAMC']) as $famc) {
                if (trim($famc->value(), '@') !== $family->xref()) {
                    continue;
                }
                $pedi = strtolower(trim($famc->attribute('PEDI')));
                $stat = strtolower(trim($famc->attribute('STAT')));
                $explicitParentage = $explicitParentage || $pedi !== '' || in_array($stat, ['disproven', 'challenged'], true);
                $parentage[] = in_array($stat, ['disproven', 'challenged'], true) ? 'unspecified' : match ($pedi) {
                    '', 'birth' => 'birth',
                    'adopted', 'foster', 'rada' => $pedi,
                    default => 'unspecified',
                };
            }
            if ($parentage === []) {
                // CHIL itself documents assignment to this family. Missing
                // reciprocal FAMC/PEDI is not evidence against the convention.
                $parentage = ['birth'];
            }
            // Some supported GEDCOM producers record parent-specific links on
            // FAM:CHIL. An adoption/step link to only one parent is not joint
            // biological parentage, even when FAMC has no PEDI.
            $father = trim($link->attribute('_FREL'));
            $mother = trim($link->attribute('_MREL'));
            if ($father !== '' || $mother !== '') {
                $base = count(array_unique($parentage)) === 1 ? $parentage[0] : 'unspecified';
                $normalize = static fn (string $value): string => match (strtolower($value)) {
                    'birth', 'biological', 'natural' => 'birth',
                    'adopted', 'adoptive' => 'adopted',
                    'foster' => 'foster',
                    'rada' => 'rada',
                    default => 'unspecified',
                };
                $fatherType = $father === '' ? $base : $normalize($father);
                $motherType = $mother === '' ? $base : $normalize($mother);
                $parentage = [$fatherType === $motherType && (!$explicitParentage || $fatherType === $base) ? $fatherType : 'unspecified'];
                $explicitParentage = true;
            }
            foreach ($child->facts(['ADOP']) as $adoption) {
                if (!preg_match('/\n2 FAMC @' . preg_quote($family->xref(), '/') . '@(?:\n|$)/', $adoption->gedcom())) {
                    continue;
                }
                if (!preg_match('/\n3 ADOP BOTH(?:\n|$)/', $adoption->gedcom())) {
                    $parentage[] = 'unspecified'; // Not adopted jointly.
                } elseif ($explicitParentage) {
                    $parentage[] = 'adopted';
                } else {
                    $parentage = ['adopted'];
                }
                $explicitParentage = true;
            }
            $parentage = array_values(array_unique($parentage));
            $types[] = count($parentage) === 1 ? $parentage[0] : 'unspecified';
        }
        // Stable labels independent of GEDCOM child order; no child counts.
        $types = array_values(array_intersect(['birth', 'adopted', 'foster', 'rada', 'unspecified'], array_unique($types)));
        return [$types, $hasChildren];
    }
}
