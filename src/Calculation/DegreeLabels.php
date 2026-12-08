<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\PlainText;

/** Format and order Degree paths without changing their topology. */
final class DegreeLabels
{
    /** @param array<int,string> $path @param array<string,Individual> $individuals */
    public function degreePathLabel(array $path, array $graph, array $individuals): string
    {
        $first = array_shift($path);
        $label = PlainText::fromHtml(ExtendedFamilySupport::individualName($individuals[$first]));
        $previous = $first;

        foreach ($path as $xref) {
            $relationship = ExtendedFamilySupport::relationshipNameToProband($individuals[$xref],
                $individuals[$previous]);
            if ($relationship === '') {
                $relationship = PlainText::fromHtml(
                    $this->degreeFallbackRelationship($graph[$previous][$xref] ?? '', $individuals[$xref]));
            }
            $label .= ' → ' . $relationship . ' ' .
                PlainText::fromHtml(ExtendedFamilySupport::individualName($individuals[$xref]));
            $previous = $xref;
        }

        return $label;
    }

    private function degreeFallbackRelationship(string $relation, Individual $person): string
    {
        return match ($relation) {
            'parent' => match (WebtreesCompatibility::sexValue($person)) {
                'M' => MoreI18N::xlate('Father'),
                'F' => MoreI18N::xlate('Mother'),
                default => MoreI18N::xlate('Parent'),
            },
            'child' => match (WebtreesCompatibility::sexValue($person)) {
                'M' => MoreI18N::xlate('Son'),
                'F' => MoreI18N::xlate('Daughter'),
                default => MoreI18N::xlate('Child'),
            },
            'sibling' => match (WebtreesCompatibility::sexValue($person)) {
                'M' => MoreI18N::xlate('Brother'),
                'F' => MoreI18N::xlate('Sister'),
                default => MoreI18N::xlate('Sibling'),
            },
            default => MoreI18N::xlate('Partner'),
        };
    }

    /** @param array{degrees:array<int,int>,paths:array<int,string>}|null $data */
    public function degreePathSortKey(?array $data, int $degree): string
    {
        if ($degree === 0) {
            return '';
        }

        $paths = [];
        foreach ($data['degrees'] ?? [] as $index => $pathDegree) {
            if ($pathDegree === $degree) {
                $paths[] = $data['paths'][$index];
            }
        }
        sort($paths, SORT_NATURAL | SORT_FLAG_CASE);

        return $paths[0] ?? '';
    }
}
