<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ParentChildRelation;

/** Build the graph used to detect family role loops. */
final class FamilyRoleLoopGraph
{
    /**
     * @param array<string,Individual> $individuals
     * @return array{adjacency:array<string,array<int,array<string,mixed>>>,spouseEdges:array<int,array<string,mixed>>}
     */
    public function familyRoleLoopGraph(array $individuals): array
    {
        $edges = [];
        $adjacency = [];
        $spouseEdges = [];

        foreach ($individuals as $xref => $individual) {
            $adjacency[$xref] = [];
        }

        foreach ($individuals as $individual) {
            foreach ($individual->spouseFamilies() as $family) {
                $this->addFamilyRoleLoopFamilyEdges($family, $individuals, $edges, $adjacency, $spouseEdges);
            }

            foreach ($individual->childFamilies() as $family) {
                $this->addFamilyRoleLoopFamilyEdges($family, $individuals, $edges, $adjacency, $spouseEdges);
            }
        }

        usort($spouseEdges, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        return [
            'adjacency' => $adjacency,
            'spouseEdges' => $spouseEdges,
        ];
    }

    /**
     * @param array<string,Individual> $individuals
     * @param array<string,array<string,mixed>> $edges
     * @param array<string,array<int,array<string,mixed>>> $adjacency
     * @param array<int,array<string,mixed>> $spouseEdges
     */
    private function addFamilyRoleLoopFamilyEdges(Family $family, array $individuals, array &$edges, array
        &$adjacency, array &$spouseEdges): void
    {
        $spouses = $family->spouses();
        $spouses = array_values(array_filter(
            is_array($spouses) ? $spouses : iterator_to_array($spouses),
            static fn (Individual $individual): bool => isset($individuals[$individual->xref()])
        ));

        for ($left = 0; $left < count($spouses); $left++) {
            for ($right = $left + 1; $right < count($spouses); $right++) {
                $edge = $this->addFamilyRoleLoopEdge('spouse', $spouses[$left], $spouses[$right], $family, $edges,
                    $adjacency);
                if ($edge !== null) {
                    $spouseEdges[] = $edge;
                }
            }
        }

        foreach (ChildFamilyLinks::children($family) as $child) {
            if (!isset($individuals[$child->xref()])) {
                continue;
            }

            foreach ($spouses as $parent) {
                $this->addFamilyRoleLoopEdge('descent', $parent, $child, $family, $edges, $adjacency,
                    ParentChildRelation::type($parent, $child, $family));
            }
        }
    }

    /**
     * @param array<string,array<string,mixed>> $edges
     * @param array<string,array<int,array<string,mixed>>> $adjacency
     * @return array<string,mixed>|null
     */
    private function addFamilyRoleLoopEdge(string $type, Individual $from, Individual $to, Family $family, array
        &$edges, array &$adjacency, ?string $parentage = null): ?array
    {
        if ($from->xref() === $to->xref()) {
            return null;
        }

        $pair = [$from->xref(), $to->xref()];
        sort($pair);
        $id = $type . ':' . $family->xref() . ':' . implode(':', $pair);

        if (isset($edges[$id])) {
            return null;
        }

        $edge = [
            'id' => $id,
            'type' => $type,
            'a' => $type === 'descent' ? $from->xref() : $pair[0],
            'b' => $type === 'descent' ? $to->xref() : $pair[1],
            'familyXref' => $family->xref(),
            'parentage' => $parentage,
        ];

        $edges[$id] = $edge;
        $adjacency[$from->xref()][] = $edge;
        $adjacency[$to->xref()][] = $edge;

        return $edge;
    }
}
