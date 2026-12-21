<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use InvalidArgumentException;

/** Numeric, already authorised parent graph. Does not read records or infer permissions. */
final class PedigreeCoefficientGraph
{
    /** @var array<string,int> */
    private array $ids = [];
    /** @var array<int,array{0:?int,1:?int}> */
    private array $parents = [];
    /** @var array<int,int> */
    private array $ranks = [];
    /** @var array<int,string> */
    private array $unavailable = [];

    /**
     * @param array<string,array{father:?string,mother:?string}> $pedigree
     * @param list<string> $ambiguous People with an unresolved biological parent role.
     */
    public function __construct(array $pedigree, array $ambiguous = [], array $unavailable = [])
    {
        foreach (array_keys($pedigree) as $xref) {
            $this->ids[$xref] = count($this->ids);
        }
        foreach ($pedigree as $xref => $row) {
            $this->parents[$this->ids[$xref]] = [$this->parentId($row['father']), $this->parentId($row['mother'])];
        }
        foreach ($ambiguous as $xref) {
            if (!isset($this->ids[$xref])) {
                throw new InvalidArgumentException('Ambiguous individual is absent from the authorised graph.');
            }
            $this->unavailable[$this->ids[$xref]] = 'incomplete_parentage';
        }
        foreach ($unavailable as $xref => $reason) {
            if (isset($this->ids[$xref])) {
                $this->unavailable[$this->ids[$xref]] = $reason;
            }
        }
        $this->index();
    }

    public function id(string $xref): ?int
    {
        return $this->ids[$xref] ?? null;
    }

    public function unavailable(int $id): ?string
    {
        return $this->unavailable[$id] ?? null;
    }

    /** @return array{0:int,1:int} Younger endpoint last, independent of record/date order. */
    public function pair(int $a, int $b): array
    {
        return $this->ranks[$a] <= $this->ranks[$b] ? [$a, $b] : [$b, $a];
    }

    /** @return array{0:?int,1:?int} */
    public function parents(int $id): array
    {
        return $this->parents[$id];
    }

    private function parentId(?string $xref): ?int
    {
        if ($xref === null) {
            return null;
        }
        if (!isset($this->ids[$xref])) {
            throw new InvalidArgumentException('Parent is absent from the authorised graph.');
        }
        return $this->ids[$xref];
    }

    /** Kahn ordering: unprocessed nodes are cycles or descendants of cycles. */
    private function index(): void
    {
        $remaining = [];
        $children = [];
        $queue = [];
        foreach ($this->parents as $id => $parents) {
            $remaining[$id] = 0;
            foreach ($parents as $parent) {
                if ($parent !== null) {
                    ++$remaining[$id];
                    $children[$parent][] = $id;
                }
            }
            if ($remaining[$id] === 0) {
                $queue[] = $id;
            }
        }
        for ($position = 0; $position < count($queue); ++$position) {
            $id = $queue[$position];
            $this->ranks[$id] = $position;
            foreach ($children[$id] ?? [] as $child) {
                if (isset($this->unavailable[$id])) {
                    $this->unavailable[$child] = $this->unavailable[$id];
                }
                if (--$remaining[$child] === 0) {
                    $queue[] = $child;
                }
            }
        }
        foreach ($remaining as $id => $count) {
            if ($count !== 0) {
                $this->unavailable[$id] = 'cyclic_parentage';
            }
        }
    }
}
