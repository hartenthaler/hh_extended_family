<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use function in_array;

/** Find shortest distances and shortcut-free Degree paths. */
final class DegreePaths
{
    public function degreeShortestDistances(array $graph, string $start): array
    {
        $distances = [$start => 0];
        $queue = [$start];
        while ($queue !== []) {
            $current = array_shift($queue);
            foreach (array_keys($graph[$current] ?? []) as $next) {
                if (!isset($distances[$next])) {
                    $distances[$next] = $distances[$current] + 1;
                    $queue[] = $next;
                }
            }
        }
        return $distances;
    }

    public function degreePaths(array $graph, string $start, string $target): array
    {
        $result = [];
        $visit = function (string $current, array $path) use (&$visit, &$result, $graph, $target): void {
            if ($current === $target) {
                $result[] = $path;
                return;
            }
            foreach (array_keys($graph[$current] ?? []) as $next) {
                if (in_array($next, $path, true)) {
                    continue;
                }

                // An induced path has no edge from the new node to an earlier,
                // non-adjacent node. Such an edge would be a shortcut and would
                // turn this route into a mere detour.
                foreach (array_slice($path, 0, -1) as $earlier) {
                    if (isset($graph[$next][$earlier])) {
                        continue 2;
                    }
                }

                $visit($next, [...$path, $next]);
            }
        };
        $visit($start, [$start]);
        usort($result, static fn (array $a, array $b): int => count($a) <=> count($b) ?: strcmp(implode('|', $a),
            implode('|', $b)));
        return $result;
    }
}
