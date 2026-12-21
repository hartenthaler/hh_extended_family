<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Lazy, private to this viewer/request, independent of biological-label and DNA options. */
final class RelationshipCoefficients
{
    private array $endpoints = [];
    private ?CoefficientAncestry $ancestry = null;
    private ?PedigreeCoefficients $kernel = null;
    private array $results = [];

    public function __construct(private readonly Individual $proband, iterable $displayed)
    {
        if ($this->available($proband)) {
            $this->endpoints[$proband->xref()] = $proband;
        }
        foreach ($displayed as $person) {
            if ($this->available($person)) {
                $this->endpoints[$person->xref()] = $person;
            }
        }
    }

    public function between(Individual $person): PedigreeCoefficientResult
    {
        if (!$this->available($person) || !$this->available($this->proband)
            || !isset($this->endpoints[$person->xref()])) {
            return PedigreeCoefficientResult::unavailable('unknown_person');
        }
        $this->prepare();
        return $this->results[$person->xref()] ??= $this->kernel->between($this->proband->xref(), $person->xref());
    }

    public function report(Individual $person): array
    {
        $result = $this->between($person);
        $report = ['result' => $result, 'notes' => [], 'paths' => [], 'pathsLimited' => false,
            'inbreedingPaths' => $person->xref() === $this->proband->xref()];
        if ($this->ancestry === null || $result->status === 'unknown_person') {
            return $report;
        }
        $report['notes'] = $this->ancestry->notesFor($this->proband->xref(), $person->xref());
        if ($result->status === 'complete' && $result->kinship > 0) {
            $paths = new CoefficientPaths($this->ancestry, $this->kernel);
            $a = $this->proband->xref();
            $b = $person->xref();
            if ($report['inbreedingPaths']) {
                ['father' => $a, 'mother' => $b] = $this->ancestry->rows[$a];
            }
            $report['paths'] = $a !== null && $b !== null ? $paths->between($a, $b) : [];
            $report['pathsLimited'] = $paths->limited;
        }
        return $report;
    }

    private function prepare(): void
    {
        if ($this->kernel !== null) {
            return;
        }
        $this->ancestry = new CoefficientAncestry($this->endpoints);
        $graph = new PedigreeCoefficientGraph(
            $this->ancestry->rows, $this->ancestry->ambiguous, $this->ancestry->unavailable,
        );
        $this->kernel = new PedigreeCoefficients($graph);
    }

    private function available(Individual $person): bool
    {
        return $person->tree()->id() === $this->proband->tree()->id() && !$person->isPendingAddition()
            && $person->canShow() && ExtendedFamilySupport::canShowIndividualName($person);
    }
}
