<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\Individual;

/** Generation ranges derived exclusively from visible records and facts. */
final class GenerationTimeline
{
    /** @param array<int,array{int,object}> $lineageRows */
    public function build(array $lineageRows, int $currentYear): array
    {
        $rows = [];
        foreach ($lineageRows as [$generation, $lineage]) {
            $births = [];
            $deaths = [];
            $missingDeath = false;
            $seen = [];
            foreach ($lineage->individuals as $person) {
                if (!$person instanceof Individual || !$person->canShow() || isset($seen[$person->xref()])) {
                    continue;
                }
                $seen[$person->xref()] = true;
                $birth = $this->year($person, 'BIRT', $currentYear);
                $death = $this->year($person, 'DEAT', $currentYear);
                if ($birth !== null) {
                    $births[] = $birth;
                }
                if ($death !== null) {
                    $deaths[] = $death;
                } else {
                    $missingDeath = true;
                }
            }
            if ($births === []) {
                continue;
            }
            sort($births);
            sort($deaths);
            $start = min($births);
            $extendsToPresent = $missingDeath && max($births) >= $currentYear - 110;
            $end = $extendsToPresent ? $currentYear : ($deaths === [] ? null : max($deaths));
            $medianBirth = $this->median($births);
            $medianDeath = $this->median($deaths);
            // Contradictory dates must not produce backwards or invented bars.
            if ($end !== null && $end < $start) {
                $end = null;
            }
            if ($medianDeath !== null && $medianDeath < $medianBirth) {
                $medianDeath = null;
            }
            $rows[] = ['generation' => $generation, 'relation' => $lineage->relation, 'start' => $start, 'latestBirth' => max($births), 'end' => $end, 'medianBirth' => $medianBirth, 'medianDeath' => $medianDeath, 'extendsToPresent' => $extendsToPresent];
        }
        if ($rows === []) {
            return ['rows' => [], 'min' => null, 'max' => null];
        }
        $min = min(array_column($rows, 'start'));
        $max = max(array_map(static fn (array $row): float => max($row['latestBirth'], $row['end'] ?? $row['start'], $row['medianDeath'] ?? $row['start']), $rows));
        return ['rows' => $rows, 'min' => $min, 'max' => max($min + 1, $max)];
    }

    private function year(Individual $person, string $tag, int $currentYear): ?int
    {
        foreach ($person->facts([$tag]) as $fact) {
            if (in_array(strtoupper(trim($fact->value())), ['N', 'NO'], true) || !$fact->date()->isOK()) {
                continue;
            }
            $year = $fact->date()->gregorianYear();
            if ($year <= $currentYear) {
                return $year;
            }
        }
        return null;
    }

    private function median(array $years): ?float
    {
        $count = count($years);
        return $count === 0 ? null : ($years[intdiv($count - 1, 2)] + $years[intdiv($count, 2)]) / 2;
    }
}
