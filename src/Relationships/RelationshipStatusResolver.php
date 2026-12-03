<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Family;

/** Coordinate visible evidence, child assignments and relationship history. */
final class RelationshipStatusResolver
{
    public function resolve(Family $family): RelationshipStatus
    {
        if (!$family->canShow()) {
            return new RelationshipStatus();
        }
        [$events, $zero, $positive] = (new FamilyRelationshipEvidence())->collect($family);
        [$children, $hasChildren] = (new SharedChildrenResolver())->resolve($family);
        if ($zero && !$positive && !$hasChildren) {
            $children[] = 'none';
        }
        return $this->evaluate($events, $children, $hasChildren || $positive);
    }

    /** Evaluate already-filtered evidence without accessing records. */
    public function evaluate(array $events, array $children = [], bool $hasChildren = false): RelationshipStatus
    {
        return (new RelationshipHistory())->evaluate($events, $children, $hasChildren);
    }
}
