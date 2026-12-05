<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Dna;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\VisibleBiologicalParents;

/** Bounded ancestry-path enumeration, sharing permitted parent lookups across match endpoints. */
final class AncestorPaths
{
    public bool $limited = false;
    /** @var array<string,int> Configured search boundaries reached, never counts of hidden records. */
    public array $limits = [];
    private array $parents = [];
    private int $pathCount = 0;
    private int $connectionCount = 0;

    public function __construct(
        private readonly VisibleBiologicalParents $links = new VisibleBiologicalParents(),
        private readonly int $maxDepth = 12,
    ) {
    }

    /** @return array<string,list<list<Individual>>> */
    public function from(Individual $start): array
    {
        $found = [];
        $queue = new \SplQueue();
        $queue->enqueue([$start]);
        while (!$queue->isEmpty()) {
            $path = $queue->dequeue();
            $person = $path[array_key_last($path)];
            $xref = $person->xref();
            if (++$this->pathCount > 20000) {
                $this->limit('ancestor_paths', 20000);
                break;
            }
            if (count($found[$xref] ?? []) >= 16) {
                $this->limit('paths_per_ancestor', 16);
                continue;
            }
            $found[$xref][] = $path;
            foreach ($this->parentsOf($person) as $parent) {
                if (in_array($parent->xref(), array_map(static fn ($p) => $p->xref(), $path), true)) {
                    $this->limit('cycle', 0);
                    continue;
                }
                if (count($path) > $this->maxDepth) {
                    $this->limit('depth', $this->maxDepth);
                    continue;
                }
                if ($queue->count() >= 4096) {
                    $this->limit('queue', 4096);
                    continue;
                }
                $queue->enqueue([...$path, $parent]);
            }
        }
        return $found;
    }

    /** @return array<string,Individual> */
    public function parentsOf(Individual $person): array
    {
        $xref = $person->xref();
        if (!isset($this->parents[$xref])) {
            if (count($this->parents) >= 4000) {
                $this->limit('parents', 4000);
                return [];
            }
            $this->parents[$xref] = $this->links->parents($person);
        }
        return $this->parents[$xref];
    }

    /** @return list<list<Individual>> */
    public function between(array $first, array $second): array
    {
        $paths = [];
        foreach (array_intersect_key($first, $second) as $ancestor => $leftPaths) {
            foreach ($leftPaths as $left) {
                foreach ($second[$ancestor] as $right) {
                    $leftIds = array_map(static fn ($p) => $p->xref(), $left);
                    $rightIds = array_map(static fn ($p) => $p->xref(), $right);
                    if (count(array_intersect($leftIds, $rightIds)) !== 1) {
                        continue;
                    }
                    $path = [...$left, ...array_slice(array_reverse($right), 1)];
                    $key = implode(':', array_map(static fn ($p) => $p->xref(), $path));
                    if ($this->connectionCount >= 4096) {
                        $this->limit('connections', 4096);
                        return array_values($paths);
                    }
                    if (!isset($paths[$key])) {
                        ++$this->connectionCount;
                    }
                    $paths[$key] = $path;
                    if (count($paths) >= 256) {
                        $this->limit('connections_per_match', 256);
                        return array_values($paths);
                    }
                }
            }
        }
        return array_values($paths);
    }

    private function limit(string $reason, int $value): void
    {
        $this->limited = true;
        $this->limits[$reason] = $value;
    }
}
