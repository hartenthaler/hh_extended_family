<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;

/** Describe a particular parent's visible relationship to a child, not the whole couple's. */
final class ParentChildRelation
{
    public static function type(Individual $parent, Individual $child, Family $family): ?string
    {
        if (!$parent->canShow() || !$child->canShow() || !$family->canShow()) {
            return null;
        }
        $base = ChildFamilyLinks::pedigreeType($child, $family);
        if ($base === null) {
            return null;
        }
        $roles = [];
        foreach ($family->facts(['HUSB', 'WIFE']) as $link) {
            if ($link->canShow() && $link->value() === '@' . $parent->xref() . '@') {
                $roles[] = substr($link->tag(), -4);
            }
        }
        if (count($roles) !== 1) {
            return null;
        }
        $role = $roles[0];
        $types = self::parentSpecificTypes($child, $family, $role);
        $hasAdoption = false;
        $pattern = '/\n2 FAMC @' . preg_quote($family->xref(), '/')
            . '@(?=\n|$)((?:\n(?:[3-9]|[1-9][0-9]+) [^\n]*)*)/';
        foreach ($child->facts(['ADOP']) as $adoption) {
            if (!$adoption->canShow() || !preg_match_all($pattern, $adoption->gedcom(), $assignments)) {
                continue;
            }
            $hasAdoption = true;
            foreach ($assignments[1] as $assignment) {
                if (preg_match('/\n3 ADOP (HUSB|WIFE|BOTH)(?:\n|$)/i', $assignment, $match)
                    && in_array(strtoupper($match[1]), [$role, 'BOTH'], true)) {
                    $types[] = 'ADOPTED';
                }
            }
        }
        if ($types !== []) {
            $types = array_unique($types);
            return count($types) === 1 ? reset($types) : null;
        }
        // A family-level ADOPTED value must not label the other parent as adoptive
        // when an adoption event identifies only one adopting parent (or no precise role).
        return $hasAdoption && $base === 'ADOPTED' ? null : $base;
    }

    /** @return list<string> */
    private static function parentSpecificTypes(Individual $child, Family $family, string $role): array
    {
        $types = [];
        $attribute = $role === 'HUSB' ? '_FREL' : '_MREL';
        foreach ($family->facts(['CHIL']) as $link) {
            if (!$link->canShow() || $link->value() !== '@' . $child->xref() . '@') {
                continue;
            }
            $value = strtoupper(trim($link->attribute($attribute)));
            if ($value !== '') {
                $types[] = match ($value) {
                    'BIRTH', 'BIOLOGICAL', 'NATURAL' => 'BIRTH',
                    'ADOPTED', 'ADOPTIVE' => 'ADOPTED',
                    'FOSTER' => 'FOSTER',
                    'RADA' => 'RADA',
                    default => 'UNSPECIFIED',
                };
            }
        }
        return $types;
    }
}
