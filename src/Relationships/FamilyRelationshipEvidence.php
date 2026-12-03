<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Registry;

/** Collect only evidence available to the current user. */
final class FamilyRelationshipEvidence
{
    public function collect(Family $family): array
    {
        [$events, $zero, $positive] = $this->familyEvents($family);
        return [array_merge($events, $this->deathEvents($family)), $zero, $positive];
    }

    private function familyEvents(Family $family): array
    {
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
            $type = $this->eventType($tag, $value);
            // Explicitly negated events do not prove that the event happened.
            if ($type !== '' && !in_array($value, ['N', 'NO'], true)) {
                $events[] = $this->event($type, $fact);
            }
        }
        return [$events, $zero, $positive];
    }

    private function deathEvents(Family $family): array
    {
        $events = [];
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
        return $events;
    }

    private function eventType(string $tag, string $value): string
    {
        return match ($tag) {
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
    }

    /** @return array{type:string,min:?int,max:?int} */
    private function event(string $type, Fact $fact): array
    {
        $date = $fact->date();
        // ABT/CAL/EST do not provide rigorous bounds for ordering.
        $bounded = $date->isOK() && !preg_match('/\b(ABT|CAL|EST)\b/i', $fact->attribute('DATE'));
        return [
            'type' => $type,
            'min' => $bounded ? $date->minimumJulianDay() : null,
            'max' => $bounded ? $date->maximumJulianDay() : null,
        ];
    }

}
