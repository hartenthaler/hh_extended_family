<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

/** Bounded explanation only; never used to calculate the displayed coefficient. */
final class CoefficientPaths
{
    public bool $limited = false;
    private int $work = 0;
    private int $started;
    private int $memoryBaseline;

    public function __construct(
        private readonly CoefficientAncestry $ancestry,
        private readonly PedigreeCoefficients $kernel,
    ) {
        $this->started = hrtime(true);
        $this->memoryBaseline = memory_get_usage();
    }

    public function between(string $a, string $b): array
    {
        $left = $this->from($a);
        $right = $this->from($b);
        $paths = [];
        foreach (array_intersect_key($left, $right) as $ancestor => $leftPaths) {
            $diagonal = $this->kernel->between($ancestor, $ancestor);
            if ($diagonal->status !== 'complete') {
                $this->limited = true;
                continue;
            }
            foreach ($leftPaths as $first) {
                foreach ($right[$ancestor] as $second) {
                    if (!$this->withinBudget()) {
                        return array_values($paths);
                    }
                    if (count(array_intersect($first, $second)) !== 1) {
                        continue;
                    }
                    if (count($paths) >= 64) {
                        $this->limited = true;
                        return array_values($paths);
                    }
                    $n = count($first) + count($second) - 2;
                    $key = implode(':', $first) . '|' . implode(':', $second);
                    $paths[$key] = [
                        'ancestor' => $this->ancestry->people[$ancestor],
                        'distances' => [count($first) - 1, count($second) - 1],
                        'people' => array_map(fn ($xref) => $this->ancestry->people[$xref],
                            [...$first, ...array_slice(array_reverse($second), 1)]),
                        'contribution' => 0.5 ** ($n + 1) * (1 + $diagonal->inbreedingProband),
                    ];
                }
            }
        }
        return array_values($paths);
    }

    private function from(string $xref): array
    {
        $paths = [];
        $queue = new \SplQueue();
        $queue->enqueue([$xref]);
        while (!$queue->isEmpty()) {
            if (!$this->withinBudget()) {
                break;
            }
            $path = $queue->dequeue();
            $node = $path[count($path) - 1];
            $paths[$node][] = $path;
            foreach ($this->ancestry->rows[$node] as $parent) {
                if ($parent === null) {
                    continue;
                }
                if (in_array($parent, $path, true) || $queue->count() >= 2048) {
                    $this->limited = true;
                    continue;
                }
                $queue->enqueue([...$path, $parent]);
            }
        }
        return $paths;
    }

    private function withinBudget(): bool
    {
        if (++$this->work > 8192 || (hrtime(true) - $this->started) / 1e9 > 0.25
            || memory_get_usage() - $this->memoryBaseline > 16777216 || PedigreeMemoryBudget::exhausted()) {
            $this->limited = true;
            return false;
        }
        return true;
    }
}
