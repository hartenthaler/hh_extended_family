<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Dna;

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Read the documented dna4webtrees/Gramps forms, without changing DNA records. */
final class AutosomalMatchReader
{
    public bool $limited = false;
    /** @var array<string,int> Configured search boundaries reached. */
    public array $limits = [];

    public function hasTest(Individual $person): bool
    {
        foreach ($person->facts(['EVEN', 'FACT', '_DNA']) as $fact) {
            if ($fact->isPendingDeletion()) {
                continue;
            }
            $type = strtolower(trim($fact->attribute('TYPE')));
            $value = strtolower(trim($fact->value()));
            if (($type === 'dna test' && $value === 'autosomal') || $type === 'autosomal') {
                return true;
            }
        }
        foreach ($person->facts(['ASSO', '_ASSO', 'FACT', 'EVEN']) as $fact) {
            if ($this->matchXref($fact) !== null) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string,Individual> One match per person, regardless of record direction or duplicate kits. */
    public function matches(Individual $proband): array
    {
        $this->limited = false;
        $this->limits = [];
        $matches = [];
        $this->readMatches($proband, $proband, $matches);
        $query = DB::query()->from('individuals');
        // A coarse, bounded incoming-link search. Only permitted facts below supply evidence.
        $pattern = '%@' . $proband->xref() . '@%';
        $query = method_exists($query, 'whereEqual')
            ? $query->whereEqual('i_file', $proband->tree()->id())->whereLike('i_gedcom', $pattern)
                ->orderBy(DB::ascending('i_id'))
            : $query->where('i_file', $proband->tree()->id())->where('i_gedcom', 'LIKE', $pattern)->orderBy('i_id');
        $xrefs = $query->limit(2001)->pluck('i_id');
        $count = 0;
        foreach ($xrefs as $xref) {
            if (++$count > 2000) {
                $this->limited = true;
                $this->limits['candidates'] = 2000;
                break;
            }
            $person = Registry::individualFactory()->make((string) $xref, $proband->tree());
            if ($person instanceof Individual && $person->xref() !== $proband->xref()) {
                $this->readMatches($person, $proband, $matches);
            }
        }
        ksort($matches);
        if (count($matches) > 200) {
            $this->limited = true;
            $this->limits['matches'] = 200;
            $matches = array_slice($matches, 0, 200, true);
        }
        return $matches;
    }

    /** @return array<string,array{Individual,Individual}> Visible documented match pairs, deduplicated. */
    public function pairs(Individual $proband): array
    {
        $pairs = [];
        foreach ($this->matches($proband) as $match) {
            $ids = [$proband->xref(), $match->xref()];
            sort($ids);
            $pairs[implode(':', $ids)] = [$proband, $match];
        }
        $query = DB::query()->from('individuals');
        $query = method_exists($query, 'whereEqual')
            ? $query->whereEqual('i_file', $proband->tree()->id())->whereLike('i_gedcom', '%DNA%')->orderBy(DB::ascending('i_id'))
            : $query->where('i_file', $proband->tree()->id())->where('i_gedcom', 'LIKE', '%DNA%')->orderBy('i_id');
        $count = 0;
        foreach ($query->limit(2001)->pluck('i_id') as $xref) {
            if (++$count > 2000) {
                $this->limited = true;
                $this->limits['candidates'] = 2000;
                break;
            }
            $owner = Registry::individualFactory()->make((string) $xref, $proband->tree());
            if (!$owner instanceof Individual || !$owner->canShow() || !ExtendedFamilySupport::canShowIndividualName($owner)) {
                continue;
            }
            foreach ($owner->facts(['FACT', 'EVEN', 'ASSO', '_ASSO']) as $fact) {
                $target = $this->matchXref($fact);
                if ($target === null || $target === $owner->xref()) continue;
                $other = Registry::individualFactory()->make($target, $proband->tree());
                if (!$other instanceof Individual || !$other->canShow() || !ExtendedFamilySupport::canShowIndividualName($other)) continue;
                $ids = [$owner->xref(), $other->xref()];
                sort($ids);
                $key = implode(':', $ids);
                if (!isset($pairs[$key]) && count($pairs) >= 2000) {
                    $this->limited = true;
                    $this->limits['match_pairs'] = 2000;
                    break 2;
                }
                $pairs[$key] ??= [$owner, $other];
            }
        }
        return $pairs;
    }

    private function readMatches(Individual $owner, Individual $proband, array &$matches): void
    {
        if (!$owner->canShow() || !ExtendedFamilySupport::canShowIndividualName($owner)) {
            return;
        }
        foreach ($owner->facts(['FACT', 'EVEN', 'ASSO', '_ASSO']) as $fact) {
            $xref = $this->matchXref($fact);
            if ($xref === null || ($owner !== $proband && $xref !== $proband->xref())) {
                continue;
            }
            $otherXref = $owner === $proband ? $xref : $owner->xref();
            if (count($matches) >= 200 && !isset($matches[$otherXref])) {
                $this->limited = true;
                $this->limits['matches'] = 200;
                continue;
            }
            $other = $owner === $proband ? Registry::individualFactory()->make($xref, $proband->tree()) : $owner;
            if ($other instanceof Individual && $other->xref() !== $proband->xref()
                && $other->canShow() && ExtendedFamilySupport::canShowIndividualName($other)) {
                $matches[$other->xref()] = $other;
            }
        }
    }

    /** A DNA Match fact is autosomal in dna4webtrees; ASSO requires autosomal segment evidence. */
    public function matchXref(Fact $fact): ?string
    {
        if (!$fact->canShow() || $fact->isPendingDeletion()) {
            return null;
        }
        $type = strtolower(trim($fact->attribute('TYPE')));
        $gedcom = $fact->gedcom();
        if ($type === 'dna match' && preg_match('/^\d+(?:[.,]\d+)?(?: ?cM)?$/i', $fact->value())
            && (float) str_replace(',', '.', $fact->value()) > 0) {
            if (!preg_match('/\n2 (_?ASSO) @([^@\s]+)@((?:\n[3-9] [^\n]*)*)/', $gedcom, $m)) {
                return null;
            }
            $children = preg_replace_callback('/\n([3-9]) /',
                static fn (array $line): string => "\n" . ((int) $line[1] - 1) . ' ', $m[3]);
            $link = '1 ' . $m[1] . ' @' . $m[2] . '@' . $children;
            $association = new Fact($link, $fact->record(), sha1($link));
            return $association->canShow() && !$association->isPendingDeletion() ? $m[2] : null;
        }
        if (in_array($fact->tag(), ['INDI:ASSO', 'INDI:_ASSO'], true)
            && strtoupper(trim($fact->attribute('RELA'))) === 'DNA'
            && $this->hasAutosomalSegment($this->withVisibleNote($fact))) {
            return trim($fact->value(), '@');
        }
        return null;
    }

    private function withVisibleNote(Fact $fact): string
    {
        $gedcom = $fact->gedcom();
        if (preg_match('/\n2 NOTE @([^@]+)@(?:\n|$)/', $gedcom, $match)) {
            $note = Registry::noteFactory()->make($match[1], $fact->record()->tree());
            return $note !== null && $note->canShow() ? $gedcom . "\n" . $note->getNote() : '';
        }
        return $gedcom;
    }

    private function hasAutosomalSegment(string $gedcom): bool
    {
        // CSV/TSV or GenWiki Markdown rows in an inline NOTE; never interpret an arbitrary DNA mention.
        $columns = [0, 1, 2, 3];
        foreach (explode("\n", $gedcom) as $line) {
            $line = preg_replace('/^\d+ (?:NOTE|CONT) ?/', '', $line);
            $delimiter = str_contains($line, '|') ? '|'
                : (str_contains($line, "\t") ? "\t" : (str_contains($line, ';') ? ';' : ','));
            $cells = array_map('trim', explode($delimiter, trim($line, " |\t\r")));
            $header = $this->segmentColumns($cells);
            if ($header !== null) {
                $columns = $header;
                continue;
            }
            if (count($columns) === 4 && $this->isAutosomalSegment($cells, $columns)) {
                return true;
            }
        }
        return false;
    }

    /** @return list<int>|null Null for data rows; an empty list for an incomplete table header. */
    private function segmentColumns(array $cells): ?array
    {
        $header = array_map(static fn (string $cell): string =>
            (string) preg_replace('/[\s_()\-]+/u', '', mb_strtolower($cell)), $cells);
        $aliases = [
            ['chromosome', 'chromosom', 'chr'],
            ['start', 'startposition', 'anfangsposition'],
            ['end', 'endposition'],
            ['cm', 'size', 'sizecm', 'größe', 'größecm', 'centimorgans'],
        ];
        $columns = [];
        foreach ($aliases as $names) {
            foreach ($header as $index => $name) {
                if (in_array($name, $names, true)) {
                    $columns[] = $index;
                    break;
                }
            }
        }
        if (array_intersect($header, $aliases[0]) === []) {
            return null;
        }
        return count($columns) === 4 ? $columns : [];
    }

    /** @param list<int> $columns Chromosome, start, end and cM column indexes. */
    private function isAutosomalSegment(array $cells, array $columns): bool
    {
        [$chromosome, $start, $end, $cm] = array_map(static fn (int $index): string =>
            $cells[$index] ?? '', $columns);
        $cm = str_replace(',', '.', $cm);
        return ctype_digit($chromosome) && (int) $chromosome >= 1 && (int) $chromosome <= 22
            && is_numeric($start) && is_numeric($end) && (float) $end > (float) $start
            && preg_match('/^\d+(?:\.\d+)?(?:\s*cM)?$/i', $cm) === 1 && (float) $cm > 0;
    }
}
