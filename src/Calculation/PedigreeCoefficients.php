<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use InvalidArgumentException;

/**
 * Wright/Malécot kinship recurrence with bounded, iterative memoisation.
 * See docs/relationship-coefficients.md. This is not Meuwissen–Luo's algorithm.
 * One instance belongs to one authorised request; never share it across viewers.
 */
final class PedigreeCoefficients
{
    /** @var array<string,float> */
    private array $memo = [];
    private int $started = 0;
    private int $elapsed = 0;
    private int $retainedBytes = 0;
    private int $memoryBaseline = 0;
    private ?string $limit = null;

    public function __construct(
        private readonly PedigreeCoefficientGraph $graph,
        private readonly int $maxPairs = 100000,
        private readonly float $maxSeconds = 1.0,
        private readonly int $maxAdditionalBytes = 16777216,
    ) {
        if ($maxPairs < 1 || $maxSeconds <= 0 || $maxAdditionalBytes < 1) {
            throw new InvalidArgumentException('Coefficient work limits must be positive.');
        }
    }

    public function between(string $proband, string $person): PedigreeCoefficientResult
    {
        $a = $this->graph->id($proband);
        $b = $this->graph->id($person);
        if ($a === null || $b === null) {
            return PedigreeCoefficientResult::unavailable('unknown_person');
        }
        $reason = $this->graph->unavailable($a) ?? $this->graph->unavailable($b);
        if ($reason !== null) {
            return PedigreeCoefficientResult::unavailable($reason);
        }
        $this->started = hrtime(true);
        $this->memoryBaseline = memory_get_usage();
        try {
            $kinship = $this->kinship($a, $b);
            $diagonalA = $this->kinship($a, $a);
            $diagonalB = $this->kinship($b, $b);
        } finally {
            $this->elapsed += hrtime(true) - $this->started;
            $this->retainedBytes += max(0, memory_get_usage() - $this->memoryBaseline);
        }
        if ($kinship === null || $diagonalA === null || $diagonalB === null) {
            return PedigreeCoefficientResult::unavailable($this->limit ?? 'calculation_limit');
        }
        return PedigreeCoefficientResult::complete($kinship, 2 * $diagonalA - 1, 2 * $diagonalB - 1);
    }

    private function kinship(int $a, int $b): ?float
    {
        $root = $this->graph->pair($a, $b);
        $rootKey = $this->key($root);
        $stack = [$root];
        while ($stack !== []) {
            $pair = $stack[count($stack) - 1];
            $key = $this->key($pair);
            if (isset($this->memo[$key])) {
                array_pop($stack);
                continue;
            }
            if (!$this->withinBudget(count($stack))) {
                return null;
            }
            [$base, $dependencies] = $this->dependencies($pair);
            foreach ($dependencies as $dependency) {
                if (!isset($this->memo[$this->key($dependency)])) {
                    $stack[] = $dependency;
                    continue 2;
                }
            }
            $value = $base;
            foreach ($dependencies as $dependency) {
                $value += 0.5 * $this->memo[$this->key($dependency)];
            }
            $this->memo[$key] = $value;
            array_pop($stack);
        }
        return $this->memo[$rootKey];
    }

    /** @param array{0:int,1:int} $pair
     * @return array{0:float,1:list<array{0:int,1:int}>}
     */
    private function dependencies(array $pair): array
    {
        [$a, $b] = $pair;
        [$father, $mother] = $this->graph->parents($b);
        if ($a === $b) {
            return [0.5, $father !== null && $mother !== null ? [$this->graph->pair($father, $mother)] : []];
        }
        $dependencies = [];
        foreach ([$father, $mother] as $parent) {
            if ($parent !== null) {
                $dependencies[] = $this->graph->pair($a, $parent);
            }
        }
        return [0.0, $dependencies];
    }

    private function withinBudget(int $stackSize): bool
    {
        if ($this->limit !== null) {
            return false;
        }
        $this->limit = match (true) {
            count($this->memo) + $stackSize > $this->maxPairs => 'pair_limit',
            ($this->elapsed + hrtime(true) - $this->started) / 1e9 >= $this->maxSeconds => 'time_limit',
            $this->retainedBytes + memory_get_usage() - $this->memoryBaseline >= $this->maxAdditionalBytes
                || PedigreeMemoryBudget::exhausted()
                => 'memory_limit',
            default => null,
        };
        return $this->limit === null;
    }

    /** @param array{0:int,1:int} $pair */
    private function key(array $pair): string
    {
        return $pair[0] . ':' . $pair[1];
    }
}
