<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use function in_array;

/** Find and identify reportable family role cycles. */
final class FamilyRoleLoopSearch
{
    /**
     * @param array{adjacency:array<string,array<int,array<string,mixed>>>,spouseEdges:array<int,array<string,mixed>>}
     * $graph
     * @param array<string,mixed> $spouseEdge
     * @return array{nodes:array<int,string>,edges:array<int,array<string,mixed>>}|null
     */
    public function shortestReportableFamilyRoleLoopPath(array $graph, array $spouseEdge): ?array
    {
        $startXref = $spouseEdge['b'];
        $targetXref = $spouseEdge['a'];
        $queue = [[
            'xref' => $startXref,
            'nodes' => [$startXref],
            'edges' => [],
        ]];

        while ($queue !== []) {
            $current = array_shift($queue);

            if (count($current['edges']) >= 8) {
                continue;
            }

            foreach ($graph['adjacency'][$current['xref']] ?? [] as $edge) {
                if ($edge['id'] === $spouseEdge['id']) {
                    continue;
                }

                $nextXref = $edge['a'] === $current['xref'] ? $edge['b'] : $edge['a'];
                if (in_array($nextXref, $current['nodes'], true) && $nextXref !== $targetXref) {
                    continue;
                }

                $nodes = [...$current['nodes'], $nextXref];
                $edges = [...$current['edges'], $edge];

                if ($nextXref === $targetXref) {
                    if ($this->isReportableFamilyRoleLoop(array_merge([$spouseEdge['a']], $nodes),
                        array_merge([$spouseEdge], $edges))) {
                        return [
                            'nodes' => $nodes,
                            'edges' => $edges,
                        ];
                    }

                    continue;
                }

                $queue[] = [
                    'xref' => $nextXref,
                    'nodes' => $nodes,
                    'edges' => $edges,
                ];
            }
        }

        return null;
    }

    /**
     * @param array<int,string> $cycleXrefs
     * @param array<int,array<string,mixed>> $cycleEdges
     */
    public function isReportableFamilyRoleLoop(array $cycleXrefs, array $cycleEdges): bool
    {
        $distinctXrefs = array_unique($cycleXrefs);
        $spouseEdgeCount = count(array_filter($cycleEdges, static fn (array $edge): bool => $edge['type'] ===
            'spouse'));
        $descentEdgeCount = count(array_filter($cycleEdges, static fn (array $edge): bool => $edge['type'] ===
            'descent'));

        return count($distinctXrefs) >= 4 && $spouseEdgeCount >= 1 && $descentEdgeCount >= 1;
    }

    /**
     * @param array<int,string> $cycleXrefs
     */
    public function canonicalFamilyRoleLoopKey(array $cycleXrefs): string
    {
        if (count($cycleXrefs) > 1 && $cycleXrefs[0] === $cycleXrefs[count($cycleXrefs) - 1]) {
            array_pop($cycleXrefs);
        }

        $variants = [];
        foreach ([$cycleXrefs, array_reverse($cycleXrefs)] as $xrefs) {
            $count = count($xrefs);
            for ($offset = 0; $offset < $count; $offset++) {
                $variants[] = implode('>', array_merge(array_slice($xrefs, $offset), array_slice($xrefs, 0, $offset)));
            }
        }

        sort($variants);

        return $variants[0] ?? '';
    }
}
