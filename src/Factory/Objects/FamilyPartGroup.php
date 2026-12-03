<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatus;

/**
 * One rendered group inside an extended-family part.
 */
class FamilyPartGroup
{
    /**
     * @param array<int,GroupEntry> $entries
     */
    public function __construct(
        public string $groupName = '',
        public array $entries = [],
        public ?Individual $partner = null,
        public ?Family $family = null,
        public RelationshipStatus|string $familyStatus = '',
        public RelationshipStatus|string $partnerFamilyStatus = '',
        /** @var array<string,Family> Each connection is retained, including the same pair. */
        public array $partnerFamilies = [],
    ) {
    }

    public function addEntry(GroupEntry $entry): void
    {
        $this->entries[] = $entry;
    }
}
