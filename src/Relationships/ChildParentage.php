<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;

/** Combine visible pedigree and adoption statements for one child and FAM. */
final class ChildParentage
{
    private array $types = [];
    private bool $explicit = false;

    public function __construct(
        private readonly Individual $child,
        private readonly Family $family,
        private readonly Fact $link,
    ) {
    }

    public function resolve(): string
    {
        $this->types = [];
        $this->explicit = false;
        $this->readPedigree();
        // A CHIL assignment without a different statement defaults to birth.
        if ($this->types === []) {
            $this->types = ['birth'];
        }
        $this->applyParentSpecificLinks();
        $this->applyAdoptions();
        return $this->commonType();
    }

    private function readPedigree(): void
    {
        foreach ($this->child->facts(['FAMC']) as $fact) {
            if (trim($fact->value(), '@') !== $this->family->xref()) {
                continue;
            }
            $pedi = strtolower(trim($fact->attribute('PEDI')));
            $contested = in_array(strtolower(trim($fact->attribute('STAT'))), ['disproven', 'challenged'], true);
            $this->explicit = $this->explicit || $pedi !== '' || $contested;
            $this->types[] = $contested ? 'unspecified' : $this->pedigreeType($pedi);
        }
    }

    private function pedigreeType(string $value): string
    {
        return match ($value) {
            '', 'birth' => 'birth',
            'adopted', 'foster', 'rada' => $value,
            default => 'unspecified',
        };
    }

    private function applyParentSpecificLinks(): void
    {
        $father = trim($this->link->attribute('_FREL'));
        $mother = trim($this->link->attribute('_MREL'));
        if ($father === '' && $mother === '') {
            return;
        }
        $base = $this->commonType();
        $fatherType = $father === '' ? $base : $this->parentSpecificType($father);
        $motherType = $mother === '' ? $base : $this->parentSpecificType($mother);
        $consistent = $fatherType === $motherType && (!$this->explicit || $fatherType === $base);
        $this->types = [$consistent ? $fatherType : 'unspecified'];
        $this->explicit = true;
    }

    private function parentSpecificType(string $value): string
    {
        return match (strtolower($value)) {
            'birth', 'biological', 'natural' => 'birth',
            'adopted', 'adoptive' => 'adopted',
            'foster' => 'foster',
            'rada' => 'rada',
            default => 'unspecified',
        };
    }

    private function applyAdoptions(): void
    {
        $familyPattern = '/\n2 FAMC @' . preg_quote($this->family->xref(), '/') . '@(?:\n|$)/';
        foreach ($this->child->facts(['ADOP']) as $adoption) {
            if (preg_match($familyPattern, $adoption->gedcom())) {
                $this->applyAdoption($adoption);
            }
        }
    }

    private function applyAdoption(Fact $adoption): void
    {
        if (!preg_match('/\n3 ADOP BOTH(?:\n|$)/', $adoption->gedcom())) {
            $this->types[] = 'unspecified';
        } elseif ($this->explicit) {
            $this->types[] = 'adopted';
        } else {
            $this->types = ['adopted'];
        }
        $this->explicit = true;
    }

    private function commonType(): string
    {
        return count(array_unique($this->types)) === 1 ? $this->types[0] : 'unspecified';
    }
}
