<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** One authorised ancestor closure shared by every displayed occurrence and filter. */
final class CoefficientAncestry
{
    public array $people = [];
    public array $rows = [];
    public array $notes = [];
    public array $ambiguous = [];
    public array $unavailable = [];

    public function __construct(
        iterable $endpoints,
        private readonly VisibleBiologicalParents $resolver = new VisibleBiologicalParents(),
        private readonly int $maxPeople = 10000,
        private readonly float $maxSeconds = 2.0,
        private readonly int $maxBytes = 33554432,
    ) {
        $started = hrtime(true);
        $memory = memory_get_usage();
        foreach ($endpoints as $person) {
            $this->add($person);
        }
        $queue = array_keys($this->people);
        for ($position = 0; $position < count($queue); ++$position) {
            $xref = $queue[$position];
            if ((hrtime(true) - $started) / 1e9 >= $this->maxSeconds
                || memory_get_usage() - $memory >= $this->maxBytes || PedigreeMemoryBudget::exhausted()) {
                foreach (array_slice($queue, $position) as $pending) {
                    $this->unavailable[$pending] = 'ancestry_limit';
                }
                break;
            }
            $resolved = $this->resolver->resolve($this->people[$xref]);
            $this->notes[$xref] = $resolved['notes'];
            if ($resolved['ambiguous']) {
                $this->ambiguous[] = $xref;
            }
            foreach (['father', 'mother'] as $role) {
                $parent = $resolved[$role];
                if ($parent === null) {
                    continue;
                }
                $known = isset($this->people[$parent->xref()]);
                if (!$this->add($parent)) {
                    $this->unavailable[$xref] = 'ancestry_limit';
                    continue;
                }
                $this->rows[$xref][$role] = $parent->xref();
                if (!$known) {
                    $queue[] = $parent->xref();
                }
            }
        }
    }

    private function add(Individual $person): bool
    {
        $xref = $person->xref();
        if (isset($this->people[$xref])) {
            return true;
        }
        if (count($this->people) >= $this->maxPeople || $person->isPendingAddition()
            || !$person->canShow() || !ExtendedFamilySupport::canShowIndividualName($person)) {
            return false;
        }
        $this->people[$xref] = $person;
        $this->rows[$xref] = ['father' => null, 'mother' => null];
        return true;
    }

    /** Notes only on these endpoints' permitted ancestry, never on unrelated displayed people. */
    public function notesFor(string ...$endpoints): array
    {
        $seen = [];
        $notes = [];
        $queue = $endpoints;
        for ($position = 0; $position < count($queue); ++$position) {
            $xref = $queue[$position];
            if (isset($seen[$xref])) {
                continue;
            }
            $seen[$xref] = true;
            $notes = array_merge($notes, $this->notes[$xref] ?? []);
            foreach ($this->rows[$xref] ?? [] as $parent) {
                if ($parent !== null) {
                    $queue[] = $parent;
                }
            }
        }
        return array_values(array_unique($notes));
    }
}
