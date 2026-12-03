<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyRoleLoop;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyRoleLoopStep;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyRoleLoopSummary;

/** Assemble visible family role loops for the summary. */
final class FamilyRoleLoopDetector
{
    public function __construct(
        private readonly FamilyRecords $familyRecords,
        private readonly FamilyRoleLoopGraph $familyRoleLoopGraph,
        private readonly FamilyRoleLoopSearch $familyRoleLoopSearch,
    ) {
    }

    /**
     * Detect compact family role loops in the displayed extended-family graph.
     *
     * The graph follows the kinship-network idea of directed filiation arcs and
     * undirected marriage edges, but reports only closed paths that contain a
     * spouse edge and a non-trivial parent-child path.
     *
     * @param object $extendedFamily
     * @return FamilyRoleLoopSummary
     */
    public function familyRoleLoopSummary(object $extendedFamily): FamilyRoleLoopSummary
    {
        $individuals = $this->familyRecords->extendedFamilyMemberIndividuals($extendedFamily);

        if (count($individuals) < 4) {
            return new FamilyRoleLoopSummary();
        }

        $graph = $this->familyRoleLoopGraph->familyRoleLoopGraph($individuals);
        $loops = [];
        $seen = [];

        foreach ($graph['spouseEdges'] as $spouseEdge) {
            $path = $this->familyRoleLoopSearch->shortestReportableFamilyRoleLoopPath($graph, $spouseEdge);

            if ($path === null) {
                continue;
            }

            $cycleXrefs = array_merge([$spouseEdge['a']], $path['nodes']);
            $cycleEdges = array_merge([$spouseEdge], $path['edges']);

            if (!$this->familyRoleLoopSearch->isReportableFamilyRoleLoop($cycleXrefs, $cycleEdges)) {
                continue;
            }

            $cycleKey = $this->familyRoleLoopSearch->canonicalFamilyRoleLoopKey($cycleXrefs);
            if (isset($seen[$cycleKey])) {
                continue;
            }

            $seen[$cycleKey] = true;
            $loops[] = $this->familyRoleLoopFromCycle($cycleXrefs, $cycleEdges, $individuals);

            if (count($loops) >= 3) {
                break;
            }
        }

        return new FamilyRoleLoopSummary($loops);
    }

    /**
     * @param array<int,string> $cycleXrefs
     * @param array<int,array<string,mixed>> $cycleEdges
     * @param array<string,Individual> $individuals
     */
    private function familyRoleLoopFromCycle(array $cycleXrefs, array $cycleEdges, array $individuals): FamilyRoleLoop
    {
        $steps = [];
        $familyXrefs = [];
        $spouseEdgeCount = 0;
        $descentEdgeCount = 0;

        foreach ($cycleEdges as $index => $edge) {
            $individual = $individuals[$cycleXrefs[$index]];
            $familyXrefs[$edge['familyXref']] = $edge['familyXref'];
            $spouseEdgeCount += $edge['type'] === 'spouse' ? 1 : 0;
            $descentEdgeCount += $edge['type'] === 'descent' ? 1 : 0;
            $canShow = ExtendedFamilySupport::canLinkIndividual($individual);

            $steps[] = new FamilyRoleLoopStep(
                $individual,
                $this->familyRoleLoopRelationLabel($edge, $cycleXrefs[$index]),
                $edge['type'],
                $canShow,
                ExtendedFamilySupport::individualName($individual),
                $canShow ? $individual->url() : ''
            );
        }

        $closingIndividual = $individuals[$cycleXrefs[count($cycleXrefs) - 1]];
        $steps[] = new FamilyRoleLoopStep(
            $closingIndividual,
            '',
            '',
            ExtendedFamilySupport::canLinkIndividual($closingIndividual),
            ExtendedFamilySupport::individualName($closingIndividual),
            ExtendedFamilySupport::canLinkIndividual($closingIndividual) ? $closingIndividual->url() : ''
        );

        return new FamilyRoleLoop(
            $steps,
            $spouseEdgeCount,
            $descentEdgeCount,
            array_values($familyXrefs)
        );
    }

    /**
     * @param array<string,mixed> $edge
     */
    private function familyRoleLoopRelationLabel(array $edge, string $fromXref): string
    {
        if ($edge['type'] === 'spouse') {
            return I18N::translate('spouse of');
        }

        return $edge['a'] === $fromXref
            ? I18N::translate('parent of')
            : I18N::translate('child of');
    }
}
