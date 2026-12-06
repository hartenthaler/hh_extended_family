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
    private ?bool $testAvailable = null;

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
        // A visible autosomal match also documents that both endpoints were tested (ASSO-only imports).
        $this->matches ??= $this->reader->matches($this->proband);
        return $this->testAvailable ??= $this->reader->hasTest($this->proband) || $this->matches !== [];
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
        $first = $this->paths->from($this->proband);
        foreach ($this->matches as $matchXref => $match) {
            $paths = $this->paths->between($first, $this->paths->from($match));
            $people = [];
            foreach ($paths as $path) {
                $ancestor = $this->commonAncestor($path);
                foreach ($path as $index => $person) {
                    $xref = $person->xref();
                    $people[$xref]['paths'][] = $path;
                    $people[$xref]['ancestors'][] = $ancestor;
                    $people[$xref]['distances'][] = [$index, count($path) - 1 - $index];
                }
            }
            foreach ($people as $xref => $data) {
                $this->evidence[$xref][$matchXref] = [
                    'match' => $match, 'paths' => $data['paths'], 'distances' => $data['distances'],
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
            foreach ($groups as $index => $group) {
                if (array_intersect_key($nearAncestors, $group) !== []) {
                    $nearAncestors += $group;
                    unset($groups[$index]);
                }
            }
            $groups[] = $nearAncestors;
        }
        return [
            'level' => $this->paths->limited || $qualified === [] ? 1 : (count($groups) >= 2 ? 3 : 2),
            'matches' => count($rows),
            'qualifiedMatches' => count($qualified),
            'groups' => count($groups),
            'ambiguousMatches' => count(array_filter($rows, static fn ($row) => $row['ambiguous'])),
            'distantMatches' => count(array_filter($rows, static fn ($row) => !$row['near'])),
            'incompletePaths' => $this->paths->limited,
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
