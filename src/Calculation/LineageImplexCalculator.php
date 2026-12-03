<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use function in_array;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyProband;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageImplexSummary;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageRow;
use Hartenthaler\Webtrees\Module\ExtendedFamily\RepeatedLineagePerson;

/** Count repeated positions along biological ancestor/descendant paths. */
final class LineageImplexCalculator
{
    public function __construct(
        private readonly ExtendedFamilyProband $proband,
        private readonly BiologicalFamilyLinks $biologicalFamilyLinks,
    ) {
    }

    /**
     * Detect repeated biological ancestor/descendant positions in the selected direct-line generations.
     *
     * @param array<int,LineageRow> $ancestorRows
     * @param array<int,LineageRow> $descendantRows
     * @return LineageImplexSummary
     */
    public function lineageImplexSummary(array $ancestorRows, array $descendantRows): LineageImplexSummary
    {
        $ancestorDepth = $this->maxLineageDepth($ancestorRows);
        $descendantDepth = $this->maxLineageDepth($descendantRows);

        $ancestors = $ancestorDepth > 0 ? $this->repeatedLineagePositions($ancestorDepth, 'ancestors') : [];
        $descendants = $descendantDepth > 0 ? $this->repeatedLineagePositions($descendantDepth, 'descendants') : [];

        return new LineageImplexSummary(
            $ancestors,
            $descendants,
            $ancestors !== [],
            $descendants !== [],
            $ancestors !== [] || $descendants !== []
        );
    }

    /**
     * @param array<int,LineageRow> $rows
     * @return int
     */
    private function maxLineageDepth(array $rows): int
    {
        $maxDepth = 0;

        foreach ($rows as $row) {
            $maxDepth = max($maxDepth, (int) $row->generation - 1);
        }

        return $maxDepth;
    }

    /**
     * @param int $maxDepth
     * @param string $direction
     * @return array<string,RepeatedLineagePerson>
     */
    private function repeatedLineagePositions(int $maxDepth, string $direction): array
    {
        $positionsByXref = [];
        $current = [[
            'individual' => $this->proband->indi,
            'path' => [$this->proband->indi->xref()],
        ]];

        for ($depth = 1; $depth <= $maxDepth; $depth++) {
            $next = [];

            foreach ($current as $position) {
                $relatives = $direction === 'ancestors'
                    ? $this->biologicalFamilyLinks->biologicalParents($position['individual'])
                    : $this->biologicalFamilyLinks->biologicalChildren($position['individual']);

                foreach ($relatives as $relative) {
                    $path = [...$position['path'], $relative->xref()];
                    $pathKey = implode('>', $path);
                    $positionsByXref[$relative->xref()]['individual'] = $relative;
                    $positionsByXref[$relative->xref()]['paths'][$pathKey] = $path;
                    $positionsByXref[$relative->xref()]['generations'][$depth] = true;

                    if (!in_array($relative->xref(), $position['path'], true)) {
                        $next[] = [
                            'individual' => $relative,
                            'path' => $path,
                        ];
                    }
                }
            }

            $current = $next;
        }

        $repeated = [];
        foreach ($positionsByXref as $xref => $position) {
            $pathCount = count($position['paths'] ?? []);

            if ($pathCount > 1) {
                $repeated[$xref] = new RepeatedLineagePerson(
                    $position['individual'],
                    $pathCount,
                    array_keys($position['generations'] ?? [])
                );
            }
        }

        uasort($repeated, static fn (RepeatedLineagePerson $a, RepeatedLineagePerson $b): int => $b->pathCount <=>
            $a->pathCount ?: ExtendedFamilySupport::individualName($a->individual) <=>
            ExtendedFamilySupport::individualName($b->individual));

        return $repeated;
    }
}
