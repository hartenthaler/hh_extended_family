<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Tree;

/** Core visibility checks used by the shared-place resolver. */
final readonly class VisibilityPolicy
{
    public function __construct(public Tree $tree) {}

    public function record(?GedcomRecord $record): bool
    {
        return $record !== null && $record->tree()->id() === $this->tree->id() && $record->canShow();
    }

    public function facts(GedcomRecord $record, array $tags = []): array
    {
        if (!$this->record($record)) {
            return [];
        }
        return array_values(array_filter($record->facts($tags)->all(),
            static fn ($fact): bool => $fact->canShow() && !$fact->isPendingDeletion()));
    }
}
