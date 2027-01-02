<?php
/*
 * webtrees - extended family part
 *
 * Copyright (C) 2021 Hermann Hartenthaler. All rights reserved.
 *
 * webtrees: online genealogy / web based family history software
 * Copyright (C) 2021 webtrees development team.
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; If not, see <https://www.gnu.org/licenses/>.
 */

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use function array_filter;
use function in_array;
use function preg_match;
use function strtolower;
use function trim;

/** Visible personal badges and child-linkage labels for the displayed family. */
final class PersonLabels
{
    /**
     * Core webtrees relationship labels used in group headings.
     *
     * @return object{
     *     brother:string,
     *     child:string,
     *     daughter:string,
     *     sibling:string,
     *     sister:string,
     *     son:string
     * }
     */
    public static function coreRelationshipLabels(): object
    {
        return (object)[
            'brother'  => MoreI18N::xlate('Brother'),
            'child'    => MoreI18N::xlate('Child'),
            'daughter' => MoreI18N::xlate('Daughter'),
            'sibling'  => MoreI18N::xlate('Sibling'),
            'sister'   => MoreI18N::xlate('Sister'),
            'son'      => MoreI18N::xlate('Son'),
        ];
    }

    /**
     * generate an array of labels for a child
     *
     * @param Individual $child
     * @param Family|null $family Family in which the child is displayed; null uses its first child family.
     * @return array<int,string> with child labels
     */
    public static function generateChildLabels(Individual $child, ?Family $family = null): array
    {
        $familyLink = self::childFamilyLink($child, $family);
        return array_merge(array_filter([
            self::generatePedigreeLabel($child, $familyLink),
            self::generateChildLinkageStatusLabel($familyLink),
        ]), self::generateIndividualLabels($child));
    }

    /** Labels that do not describe an assignment to a particular parent family.
     *  @return array<int,string>
     */
    public static function generateIndividualLabels(Individual $individual): array
    {
        return array_filter([
            self::generateMultipleBirthLabel($individual),
            self::generateAgeLabel($individual),
        ]);
    }

    /** Status of this particular child's assignment, also used on its displayed parents. */
    public static function generateFamilyLinkageStatusLabel(Individual $child, Family $family): string
    {
        return self::generateChildLinkageStatusLabel(self::childFamilyLink($child, $family));
    }

    /**
     * Generate a SOSA label for one or more Sosa-Stradonitz numbers.
     *
     * @param array<int,int> $sosaNumbers
     * @return string
     */
    public static function generateSosaLabel(array $sosaNumbers): string
    {
        return I18N::translate('Sosa') . ' ' . implode(', ',
            array_map(static fn (int $number): string => I18N::number($number), $sosaNumbers));
    }

    /** Return the visible FAMC fact for the displayed family, without another-family fallback. */
    private static function childFamilyLink(Individual $child, ?Family $family): ?Fact
    {
        $family ??= $child->childFamilies()->first();
        if (!$family instanceof Family || !$family->canShow() || $family->tree()->id() !== $child->tree()->id()) {
            return null;
        }

        return $child->facts(['FAMC'])->first(static fn (Fact $fact): bool =>
            $fact->canShow() && $fact->value() === '@' . $family->xref() . '@');
    }

    /**
     * generate a translated pedigree label for a child
     * GEDCOM record could be for example "1 FAMC @xref@\n ...\n2 PEDI adopted"
     *
     * @param Individual $child
     * @param Fact|null $familyLink
     * @return string
     */
    private static function generatePedigreeLabel(Individual $child, ?Fact $familyLink): string
    {
        if ($familyLink === null) {
            return '';
        }

        $pedi = $familyLink->attribute('PEDI');
        return Registry::elementFactory()->make('INDI:FAMC:PEDI')->value(
            $pedi !== PedigreeLinkageType::VALUE_BIRTH ? $pedi : '', $child->tree());
    }

    /**
     * generate a child linkage status label [challenged | disproven | proven]
     * GEDCOM record is for example "1 FAMC @F1@\n2 PEDI birth\n2 STAT proven"
     *
     * @param Fact|null $familyLink
     * @return string
     */
    private static function generateChildLinkageStatusLabel(?Fact $familyLink): string
    {
        if ($familyLink === null) {
            return '';
        }

        return match (strtolower(trim($familyLink->attribute('STAT')))) {
            'challenged' => I18N::translate('Linkage challenged'),
            'disproven' => I18N::translate('Linkage disproven'),
            'proven' => I18N::translate('Linkage proven'),
            default => '',
        };
    }

    /**
     * generate a label for twins and triplets etc.
     * GEDCOM record is for example "1 ASSO @I123@\n2 RELA triplet" or "1 BIRT\n2 _ASSO @I123@\n3 RELA triplet"
     *
     * @param Individual $child
     * @return string
     */
    private static function generateMultipleBirthLabel(Individual $child): string
    {
        $multipleBirth = [
            2 => 'twin',
            3 => 'triplet',
            4 => 'quadruplet',
            5 => 'quintuplet',
            6 => 'sextuplet',
            7 => 'septuplet',
            8 => 'octuplet',
            9 => 'nonuplet',
            10 => 'decuplet',
        ];
        $childGedcom = RecordLinks::visibleGedcom($child);
        if (preg_match('/\n1 ASSO @(?:.+)@\n2 RELA (.+)/', $childGedcom, $match) ||
             preg_match('/\n2 _ASSO @(?:.+)@\n3 RELA (.+)/', $childGedcom, $match)) {
            $rela = strtolower($match[1]);
            if (in_array($rela, $multipleBirth)) {
                return self::translateMultipleBirthLabel($rela);
            }
        }
        return '';
    }

    /**
     * Translate multiple-birth labels explicitly so gettext extractors can find them.
     *
     * @param string $rela
     * @return string
     */
    private static function translateMultipleBirthLabel(string $rela): string
    {
        return match ($rela) {
            'twin'      => I18N::translate('Twin'),
            'triplet'   => I18N::translate('Triplet'),
            'quadruplet' => I18N::translate('Quadruplet'),
            'quintuplet' => I18N::translate('Quintuplet'),
            'sextuplet' => I18N::translate('Sextuplet'),
            'septuplet' => I18N::translate('Septuplet'),
            'octuplet'  => I18N::translate('Octuplet'),
            'nonuplet'  => I18N::translate('Nonuplet'),
            'decuplet'  => I18N::translate('Decuplet'),
            default     => $rela,
        };
    }

    /**
     * generate a label for children that are stillborn or died as an infant
     * GEDCOM record is for example "1 DEAT\n2 AGE INFANT" or "1 BIRT\n2 AGE STILLBORN"
     *
     * There was a performance bug when using preg_match('/\n1 BIRT((.|\s)*)\n2 AGE STILLBORN/i', $childGedcom, $match)
     *
     * @param Individual $child
     * @return string
     */
    private static function generateAgeLabel(Individual $child): string
    {     
        $childGedcom = RecordLinks::visibleGedcom($child);
        if (preg_match('/\n2 AGE STILLBORN/i', $childGedcom, $match)) {
            return I18N::translate('Stillborn');
        }        
        if (preg_match('/\n2 AGE INFANT/i', $childGedcom, $match)) {
            return I18N::translate('Died as infant');
        }
        return '';
    }
}
