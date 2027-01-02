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

namespace Hartenthaler\Webtrees\Module\ExtendedFamily;

use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatus;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatusResolver;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartRegistry;
use function mb_substr;
use function str_contains;
use function trim;

/**
 * class ExtendedFamilySupport
 *
 * static support methods for extended family
 */
class ExtendedFamilySupport
{

    /**
     * list of const for extended family
     */
    public const FAM_STATUS_EX          = 'Ex-marriage';
    public const FAM_STATUS_MARRIAGE    = 'Marriage';
    public const FAM_STATUS_FIANCEE     = 'Fiancée';
    public const FAM_STATUS_PARTNERSHIP = 'Partnership';
    public const FAM_STATUS_DIVORCED    = 'divorced';
    public const FAM_STATUS_MARRIED     = 'married';
    public const FAM_STATUS_ENGAGED     = 'engaged';
    public const FAM_STATUS_PARTNERS    = 'partners';
    public const FAM_STATUS_DIVORCED_PARTNER = 'divorced partner';
    public const FAM_STATUS_MARRIED_PARTNER  = 'married partner';
    public const FAM_STATUS_ENGAGED_PARTNER  = 'engaged partner';
    public const FAM_STATUS_PARTNER          = 'partner';

    /**
     * format generation in relation to the proband for an extended family part (e.g. '+3' or '0' or '-2'
     *
     * @param string $efp
     * @return string
     */
    public static function formatGeneration(string $efp): string
    {
        if ($efp === 'godparents_witnesses') {
            return I18N::translate('all generations');
        }

        $generation = FamilyPartRegistry::getFamilyPartParameters()[$efp]['generation'];
        if ($generation > 0) {
            return '+' . strval($generation);
        } else {
            return strval($generation);
        }
    }

    /**
     * get list of options to filter by gender
     *
     * @return array<int,string>
     */
    private static function getFilterOptionsSex(): array
    {
        return [
            'M',
            'F',
            'U',    // used for sex = "X" (other/divers) and sex ="U" (unknown)
        ];
    }

    /**
     * get list of options to filter by alive/dead
     *
     * @return array<int,string>
     */
    private static function getFilterOptionsAlive(): array
    {
        return [
            'Y',
            'N',
        ];
    }

    /**
     * get list of all combinations of filter options ['all', 'M', 'F', 'U', 'Y', 'N', 'MY', 'FN', ...]
     *
     * @return array<int,string>
     */
    public static function getFilterOptions(): array
    {
        $options = [];
        $options[] = 'all';
        foreach (self::getFilterOptionsSex() as $option) {
            $options[] = $option;
        }
        foreach (self::getFilterOptionsAlive() as $option) {
            $options[] = $option;
        }
        foreach (self::getFilterOptionsSex() as $optionSex) {
            foreach (self::getFilterOptionsAlive() as $optionAlive) {
                $options[] = $optionSex . $optionAlive;
            }
        }
        return $options;
    }
    
    /**
     * convert combined filterOption to filter option for gender of a person [all, only_M, only_F, only_U]
     *
     * @param string $filterOption [all, M, F, U, Y, N, MY, FN, ...]
     * @return string
     */
    public static function filterOptionSex(string $filterOption): string
    {
        foreach (self::getFilterOptionsSex() as  $option) {
            if (str_contains($filterOption, $option)) {
                return 'only_' . $option;
            }
        }
        return 'all';
    }

    /**
     * Check whether an individual sex value matches the configured sex filter.
     *
     * GEDCOM 7 supports sex "X" for people who do not fit the typical male/female definition.
     * The module keeps the existing filter value "U" as the combined "other or unknown" category.
     *
     * @param string $sex          GEDCOM sex value [M, F, X, U, ...]
     * @param string $filterOption [all, only_M, only_F, only_U]
     * @return bool
     */
    public static function sexMatchesFilter(string|\BackedEnum $sex, string $filterOption): bool
    {
        $sex = $sex instanceof \BackedEnum ? $sex->value : $sex;
        switch ($filterOption) {
            case 'only_M':
                return $sex === 'M';

            case 'only_F':
                return $sex === 'F';

            case 'only_U':
                return $sex !== 'M' && $sex !== 'F';

            default:
                return true;
        }
    }

    /**
     * convert combined filteroption to filter option for alive/dead status of a person [all, only_dead, only_alive]
     *
     * @param string [M, F, U, Y, N, MY, FN, ...]
     * @return string
     */
    public static function filterOptionAlive($filterOption): string
    {
        foreach (self::getFilterOptionsAlive() as  $option) {
            if (str_contains($filterOption, $option)) {
                if ($option == 'Y') {
                    return 'only_alive';
                } else {
                    return 'only_dead';
                }
            }
        }
        return 'all';            
    }

    /**
     * convert combined filterOption to a pair of filter options
     *
     * @param string $filterOption  [M, F, U, Y, N, MY, ...]
     * @return array<string,string> [sex, alive]
     */
    public static function convertFilterOptions(string $filterOption): array
    {
        return [
            'sex'   => self::filterOptionSex($filterOption),
            'alive' => self::filterOptionAlive($filterOption),
        ];
    }

   /**
    * find status of a family
    *
    * @param Family $family
    * @return RelationshipStatus
    */
    public static function findFamilyStatus(Family $family): RelationshipStatus
    {
        return (new RelationshipStatusResolver())->resolve($family);
    }

    /**
     * Translate family status for parenthetical use.
     *
     * @param RelationshipStatus|string $familyStatus
     * @return string
     */
    public static function translateFamilyStatusForParentheses(RelationshipStatus|string $familyStatus): string
    {
        return self::translateFamilyStatus($familyStatus);
    }

    /**
     * Translate family status for standalone use.
     *
     * @param RelationshipStatus|string $familyStatus
     * @return string
     */
    public static function translateFamilyStatus(RelationshipStatus|string $familyStatus): string
    {
        if ($familyStatus instanceof RelationshipStatus) {
            return $familyStatus->label();
        }
        // Empty strings still mark entries with no family connection. Legacy
        // values may be supplied by integrations; translate as status, not event.
        if ($familyStatus === '') {
            return '';
        }
        return (match ($familyStatus) {
            self::FAM_STATUS_EX => new RelationshipStatus('marriage', 'divorced'),
            self::FAM_STATUS_MARRIAGE => new RelationshipStatus('marriage'),
            self::FAM_STATUS_FIANCEE => new RelationshipStatus('engagement'),
            default => new RelationshipStatus(),
        })->label();
    }

    /**
     * Translate family status as a modifier for a partner.
     *
     * @param RelationshipStatus|string $familyStatus
     * @return string
     */
    public static function translateFamilyStatusAsPartner(RelationshipStatus|string $familyStatus): string
    {
        return self::translateFamilyStatus($familyStatus);
    }

    /**
     * Capitalize translated labels when they start a heading.
     *
     * @param string $label
     * @return string
     */
    public static function headingLabel(string $label): string
    {
        $label = trim($label);

        if ($label === '') {
            return '';
        }

        return I18N::strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
    }

    /**
     * Check whether two individuals share the same parent-family record.
     *
     * @param Individual $individual1
     * @param Individual $individual2
     * @return bool
     */
    public static function areFullSiblings(Individual $individual1, Individual $individual2): bool
    {
        foreach ($individual1->childFamilies() as $family1) {
            foreach ($individual2->childFamilies() as $family2) {
                if ($family1->xref() !== $family2->xref()) {
                    continue;
                }
                if (!self::isBiologicalChildInFamily($individual1, $family1)) {
                    continue;
                }
                if (self::isBiologicalChildInFamily($individual2, $family2)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check whether two individuals share at least one, but not the same pair of, parents.
     *
     * @param Individual $individual1
     * @param Individual $individual2
     * @return bool
     */
    public static function areHalfSiblings(Individual $individual1, Individual $individual2): bool
    {
        if (self::areFullSiblings($individual1, $individual2)) {
            return false;
        }

        return array_intersect_key(
            self::parentXrefsFromChildFamilies($individual1),
            self::parentXrefsFromChildFamilies($individual2)
        ) !== [];
    }

    /**
     * Check whether two individuals are biological full or half siblings.
     *
     * @param Individual $individual1
     * @param Individual $individual2
     * @return bool
     */
    public static function areSiblings(Individual $individual1, Individual $individual2): bool
    {
        return self::areFullSiblings($individual1, $individual2) || self::areHalfSiblings($individual1, $individual2);
    }

    /**
     * Translate a sibling label, optionally relative to another sibling.
     *
     * @param Individual $sibling
     * @param Individual|null $referenceSibling
     * @return string
     */
    public static function translateSiblingLabel(Individual $sibling, ?Individual $referenceSibling = null): string
    {
        $isHalfSibling = $referenceSibling instanceof Individual && self::areHalfSiblings($sibling, $referenceSibling);

        return match ($sibling->sex()) {
            'M'     => ($isHalfSibling ? I18N::translate('Half-brother') : MoreI18N::xlate('Brother')),
            'F'     => ($isHalfSibling ? I18N::translate('Half-sister') : MoreI18N::xlate('Sister')),
            default => ($isHalfSibling ? I18N::translate('Half-sibling') : MoreI18N::xlate('Sibling')),
        };
    }

    /**
     * Get the xrefs of all parents in all child-family records.
     *
     * @param Individual $individual
     * @return array<string,bool>
     */
    private static function parentXrefsFromChildFamilies(Individual $individual): array
    {
        $parentXrefs = [];

        foreach ($individual->childFamilies() as $family) {
            if (!self::isBiologicalChildInFamily($individual, $family)) {
                continue;
            }
            foreach ($family->spouses() as $parent) {
                $parentXrefs[$parent->xref()] = true;
            }
        }

        return $parentXrefs;
    }

    /**
     * Is this a biological child-family link?
     *
     * @param Individual $individual
     * @param Family $family
     * @return bool
     */
    private static function isBiologicalChildInFamily(Individual $individual, Family $family): bool
    {
        return self::childFamilyPedigreeType($individual, $family) === PedigreeLinkageType::VALUE_BIRTH;
    }

    /**
     * Get normalized PEDI; absent visible PEDI means birth, visible DISPROVEN means null.
     *
     * @param Individual $individual
     * @param Family $family
     * @return string|null
     */
    private static function childFamilyPedigreeType(Individual $individual, Family $family): ?string
    {
        return ChildFamilyLinks::pedigreeType($individual, $family);
    }

}
