<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Dna;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** One viewer/proband-scoped analysis, reused across boxes and filters. No stored probabilities. */
final class DnaSupport
{
    private bool $loaded = false;
    private array $evidence = [];
    private ?array $matches = null;
    private array $ancestry = [];

    public function __construct(
        private readonly Individual $proband,
        private readonly AutosomalMatchReader $reader = new AutosomalMatchReader(),
        private readonly AncestorPaths $paths = new AncestorPaths(),
    ) {
    }

    public static function permitted(Individual $proband, ?UserInterface $user = null): bool
    {
        return Auth::isMember($proband->tree(), $user) && $proband->canShow()
            && ExtendedFamilySupport::canShowIndividualName($proband);
    }

    public function eligible(): bool
    {
        if (!self::permitted($this->proband)) {
            return false;
        }
        $this->matches ??= $this->reader->pairs($this->proband);
        return $this->matches !== [];
    }

    /** @return array{level:int,assessment:array,rows:array,limited:bool,limits:array<string,int>}|null */
    public function forPerson(Individual $person): ?array
    {
        if ($person->tree()->id() !== $this->proband->tree()->id()
            || $person->xref() === $this->proband->xref() || !$person->canShow()
            || !ExtendedFamilySupport::canShowIndividualName($person) || !$this->eligible()) {
            return null;
        }
        if (!$this->loaded) {
            $this->analyse();
        }
        $rows = array_values($this->evidence[$person->xref()] ?? []);
        if ($rows === []) {
            return null;
        }
        $assessment = $this->assessment($rows);
        return ['level' => $assessment['level'], 'assessment' => $assessment, 'rows' => $rows,
            'limited' => $this->reader->limited || $this->paths->limited,
            'limits' => $this->reader->limits + $this->paths->limits];
    }

    private function analyse(): void
    {
        $this->loaded = true;
        // Prioritize matches involving known descendants before spending the
        // shared ancestry-path budget on unrelated matches. This is only an
        // ordering hint; pairs outside this small traversal are still checked.
        $descendants = [$this->proband->xref() => true];
        $queue = [$this->proband];
        for ($position = 0; $position < count($queue) && count($descendants) < 256; ++$position) {
            $parent = $queue[$position];
            foreach ($parent->spouseFamilies() as $family) {
                if (!$family->canShow()) continue;
                foreach ($family->facts(['CHIL']) as $link) {
                    $child = $link->target();
                    if (!$child instanceof Individual || isset($descendants[$child->xref()])
                        || !isset($this->paths->parentsOf($child)[$parent->xref()])) continue;
                    $descendants[$child->xref()] = true;
                    $queue[] = $child;
                    if (count($descendants) >= 256) break 2;
                }
            }
        }
        $score = fn (array $pair): int => $pair[0]->xref() === $this->proband->xref()
            || $pair[1]->xref() === $this->proband->xref() ? 0
            : (isset($descendants[$pair[0]->xref()]) || isset($descendants[$pair[1]->xref()]) ? 1 : 2);
        uasort($this->matches, static fn (array $a, array $b): int => $score($a) <=> $score($b));
        foreach ($this->matches as $pairKey => [$source, $match]) {
            $first = $this->ancestry[$source->xref()] ??= $this->paths->from($source);
            $second = $this->ancestry[$match->xref()] ??= $this->paths->from($match);
            if (!isset($first[$this->proband->xref()]) && !isset($second[$this->proband->xref()])) {
                continue;
            }
            $paths = $this->paths->between($first, $second);
            if (!array_filter($paths, fn (array $path): bool => in_array($this->proband->xref(),
                array_map(static fn (Individual $person): string => $person->xref(), $path), true))) {
                continue;
            }
            $people = [];
            foreach ($paths as $path) {
                if (!in_array($this->proband->xref(), array_map(static fn (Individual $person): string => $person->xref(), $path), true)) {
                    continue;
                }
                $ancestor = $this->commonAncestor($path);
                foreach ($path as $index => $person) {
                    $xref = $person->xref();
                    $people[$xref]['paths'][] = $path;
                    $people[$xref]['ancestors'][] = $ancestor;
                    $people[$xref]['distances'][] = [$index, count($path) - 1 - $index];
                }
            }
            foreach ($people as $xref => $data) {
                $this->evidence[$xref][$pairKey] = [
                    'source' => $source, 'match' => $match, 'paths' => $data['paths'], 'distances' => $data['distances'],
                    'ancestors' => $data['ancestors'],
                    'alternatives' => count($paths),
                    'near' => max(array_map(static fn ($d) => min($d), $data['distances'])) <= 3,
                    'ambiguous' => count($data['paths']) !== count($paths),
                ];
            }
        }
    }

    private function assessment(array $rows): array
    {
        $qualified = array_filter($rows, static fn ($row) => $row['near'] && !$row['ambiguous']);
        $groups = [];
        foreach ($qualified as $row) {
            $nearAncestors = $this->nearAncestors($row['match']);
            if ($row['source']->xref() !== $this->proband->xref()) {
                $nearAncestors += $this->nearAncestors($row['source']);
            }
            foreach ($groups as $index => $group) {
                if (array_intersect_key($nearAncestors, $group) !== []) {
                    $nearAncestors += $group;
                    unset($groups[$index]);
                }
            }
            $groups[] = $nearAncestors;
        }
        return [
            'level' => $qualified !== [] ? 3 : (array_filter($rows, static fn ($row) => $row['near']) !== [] ? 2 : 1),
            'matches' => count($rows),
            'qualifiedMatches' => count($qualified),
            'groups' => count($groups),
            'ambiguousMatches' => count(array_filter($rows, static fn ($row) => $row['ambiguous'])),
            'distantMatches' => count(array_filter($rows, static fn ($row) => !$row['near'])),
            'incompletePaths' => $this->paths->limited || $this->reader->limited,
        ];
    }

    private function commonAncestor(array $path): Individual
    {
        $ancestor = $path[0];
        foreach (array_slice($path, 1) as $person) {
            if (!isset($this->paths->parentsOf($ancestor)[$person->xref()])) {
                break;
            }
            $ancestor = $person;
        }
        return $ancestor;
    }

    /** Group endpoints with a known common ancestor within two generations; not an independence claim. */
    private function nearAncestors(Individual $person): array
    {
        $seen = [$person->xref() => true];
        $front = [$person];
        for ($depth = 0; $depth < 2; ++$depth) {
            $next = [];
            foreach ($front as $node) {
                foreach ($this->paths->parentsOf($node) as $xref => $parent) {
                    $seen[$xref] = true;
                    $next[$xref] = $parent;
                }
            }
            $front = $next;
        }
        return $seen;
    }
}
