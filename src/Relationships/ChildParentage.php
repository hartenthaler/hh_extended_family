<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;

/** Eligible, visible, accepted biological evidence, evaluated separately for each parent role. */
final class ChildParentage
{
    public bool $conflicting = false;

    public function __construct(
        private readonly Individual $child,
        private readonly Family $family,
        private readonly Fact $link,
    ) {
    }

    public function resolve(): string
    {
        $roles = $this->resolveRoles();
        return $roles['HUSB'] === $roles['WIFE'] ? $roles['HUSB'] : 'unspecified';
    }

    /** @return array{HUSB:string,WIFE:string} */
    public function resolveRoles(): array
    {
        $this->conflicting = false;
        $base = [];
        foreach (ChildFamilyLinks::facts($this->child, $this->family) as $fact) {
            if ($fact->isPendingAddition()) {
                continue;
            }
            if (in_array(strtolower(trim($fact->attribute('STAT'))), ['disproven', 'challenged'], true)) {
                return ['HUSB' => 'unspecified', 'WIFE' => 'unspecified'];
            }
            $base[] = $this->pedigreeType($fact->attribute('PEDI'));
        }
        if ($base === [] || count(array_unique($base)) !== 1) {
            $this->conflicting = count(array_unique($base)) > 1;
            return ['HUSB' => 'unspecified', 'WIFE' => 'unspecified'];
        }
        $roles = ['HUSB' => $base[0], 'WIFE' => $base[0]];
        $explicit = [];
        foreach (['HUSB' => '_FREL', 'WIFE' => '_MREL'] as $role => $attribute) {
            $value = trim($this->link->attribute($attribute));
            if ($value !== '') {
                $roles[$role] = $this->specificType($value);
                $explicit[$role] = true;
            }
        }
        return $this->applyAdoptions($roles, $explicit, $base[0]);
    }

    private function pedigreeType(string $value): string
    {
        $value = strtolower(trim($value));
        return match ($value) {
            '', 'birth' => 'birth',
            'adopted', 'foster', 'rada', 'sealing' => $value,
            default => 'unspecified',
        };
    }

    private function specificType(string $value): string
    {
        return match (strtolower(trim($value))) {
            'birth', 'biological', 'natural' => 'birth',
            'adopted', 'adoptive' => 'adopted',
            'foster' => 'foster', 'rada' => 'rada',
            default => 'unspecified',
        };
    }

    /** @param array{HUSB:string,WIFE:string} $roles
     *  @param array<string,bool> $explicit
     *  @return array{HUSB:string,WIFE:string}
     */
    private function applyAdoptions(array $roles, array $explicit, string $base): array
    {
        $adopted = [];
        $pattern = '/\n2 FAMC @' . preg_quote($this->family->xref(), '/')
            . '@(?=\n|$)((?:\n(?:[3-9]|[1-9][0-9]+) [^\n]*)*)/';
        foreach ($this->child->facts(['ADOP']) as $adoption) {
            if ($adoption->isPendingAddition()
                || !preg_match_all($pattern, $adoption->gedcom(), $assignments)) {
                continue;
            }
            foreach ($assignments[1] as $assignment) {
                if (!preg_match('/\n3 ADOP (HUSB|WIFE|BOTH)(?:\n|$)/i', $assignment, $match)) {
                    return ['HUSB' => 'unspecified', 'WIFE' => 'unspecified'];
                }
                foreach (['HUSB', 'WIFE'] as $role) {
                    if (in_array(strtoupper($match[1]), [$role, 'BOTH'], true)) {
                        $adopted[$role] = true;
                    }
                }
            }
        }
        foreach ($roles as $role => $type) {
            if (isset($adopted[$role])) {
                $conflict = isset($explicit[$role]) && $type !== 'adopted';
                $roles[$role] = $conflict ? 'unspecified' : 'adopted';
                $this->conflicting = $this->conflicting || $conflict;
            } elseif ($adopted !== [] && $base === 'adopted' && !isset($explicit[$role])) {
                $roles[$role] = 'unspecified';
            }
        }
        return $roles;
    }
}
