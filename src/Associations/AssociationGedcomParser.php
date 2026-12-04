<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Associations;

use Fisharebest\Webtrees\Gedcom;

/** Read association roles and event context from privacy-filtered GEDCOM. */
final class AssociationGedcomParser
{
    private const PROPRIETARY_NAME_TAGS = [
        '_GODP',
        '_WITN',
        '_WITNESS',
        '_SPON',
        '_SPONSOR',
    ];
    private const MULTIPLE_BIRTH_ROLES = [
        'twin',
        'triplet',
        'quadruplet',
        'quintuplet',
        'sextuplet',
        'septuplet',
        'octuplet',
        'nonuplet',
        'decuplet',
    ];

    /** @return array<int,AssociationReference> */
    public function parse(string $gedcom): array
    {
        $lines = preg_split('/\R/', $gedcom) ?: [];
        $stack = [];
        $associations = [];
        foreach ($lines as $index => $line) {
            if (preg_match('/^(\d+) ([A-Z0-9_]+)(?: (.*))?$/', $line, $match) !== 1) {
                continue;
            }
            $level = (int) $match[1];
            $tag = $match[2];
            $value = trim($match[3] ?? '');
            $stack = $this->eventStack($stack, $level, $tag);
            $role = $this->role($tag, $value, $lines, $index, $level);
            if ($role !== null) {
                $associations[] = new AssociationReference(
                    $value, $role, $this->parentEventTag($stack, $level), $tag
                );
            }
        }
        return $associations;
    }

    private function eventStack(array $stack, int $level, string $tag): array
    {
        $stack[$level] = $tag;
        foreach ($stack as $stackLevel => $unused) {
            if ($stackLevel > $level) {
                unset($stack[$stackLevel]);
            }
        }
        return $stack;
    }

    private function role(string $tag, string $value, array $lines, int $index, int $level): ?string
    {
        if (in_array($tag, ['ASSO', '_ASSO'], true)
            && preg_match('/^@(' . Gedcom::REGEX_XREF . ')@$/', $value) === 1) {
            $role = $this->associationRoleValue($lines, $index, $level);
            return $this->isMultipleBirthRole($role) ? null : $role;
        }
        return in_array($tag, self::PROPRIETARY_NAME_TAGS, true) && $value !== '' ? $tag : null;
    }

    private function childValue(array $lines, int $startIndex, int $parentLevel, string $childTag): string
    {
        for ($i = $startIndex + 1; $i < count($lines); $i++) {
            if (preg_match('/^(\d+) ([A-Z0-9_]+)(?: (.*))?$/', $lines[$i], $match) !== 1) {
                continue;
            }

            $level = (int) $match[1];
            if ($level <= $parentLevel) {
                break;
            }

            if ($level === $parentLevel + 1 && strtolower($match[2]) === strtolower($childTag)) {
                return trim($match[3] ?? '');
            }
        }

        return '';
    }

    private function associationRoleValue(array $lines, int $startIndex, int $parentLevel): string
    {
        $rela = $this->childValue($lines, $startIndex, $parentLevel, 'RELA');
        if ($rela !== '') {
            return $rela;
        }

        return $this->childValue($lines, $startIndex, $parentLevel, 'TYPE');
    }

    private function isMultipleBirthRole(string $role): bool
    {
        return in_array(strtolower(trim($role)), self::MULTIPLE_BIRTH_ROLES, true);
    }

    private function parentEventTag(array $stack, int $level): string
    {
        for ($parentLevel = $level - 1; $parentLevel >= 1; $parentLevel--) {
            $tag = $stack[$parentLevel] ?? '';

            if ($tag !== '' && $tag !== 'ASSO' && $tag !== '_ASSO') {
                return $tag;
            }
        }

        return '';
    }
}
