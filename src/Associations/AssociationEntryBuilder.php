<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Associations;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Gedcom;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\AssociatedPersonEntry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Resolve parsed associations into entries while retaining origin-record privacy checks. */
final class AssociationEntryBuilder
{
    public function __construct(
        private readonly AssociationGedcomParser $parser = new AssociationGedcomParser(),
        private readonly AssociationLabels $labels = new AssociationLabels(),
    ) {
    }

    /** @return array<int,AssociatedPersonEntry> */
    public function entries(Individual|Family $record): array
    {
        $entries = [];
        foreach ($this->parser->parse(ExtendedFamilySupport::visibleGedcom($record)) as $reference) {
            $entry = $this->entry($record, $reference);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }
        return $entries;
    }

    private function entry(Individual|Family $record, AssociationReference $reference): ?AssociatedPersonEntry
    {
        $individual = $this->linkedPerson($record, $reference->value);
        if ($reference->requiresLinkedPerson() && $individual === null) {
            return null;
        }
        return new AssociatedPersonEntry(
            $individual,
            $individual === null ? $reference->value : '',
            $this->labels->role($reference->role),
            $this->labels->event($record instanceof Family ? 'FAM' : 'INDI', $reference->eventTag),
            $record instanceof Individual ? $record : null,
            $record instanceof Family ? $record : null,
            $reference->sourceTag,
        );
    }

    private function linkedPerson(Individual|Family $record, string $value): ?Individual
    {
        if (preg_match('/^@(' . Gedcom::REGEX_XREF . ')@$/', $value, $match) !== 1) {
            return null;
        }
        $individual = Registry::individualFactory()->make($match[1], $record->tree());
        return $individual instanceof Individual ? $individual : null;
    }
}
