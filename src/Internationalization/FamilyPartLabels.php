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

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Children;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Children_in_law;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Co_parents_in_law;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Co_siblings_in_law;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Cousins;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Ex_partners_of_parents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Godparents_witnesses;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandaunts_uncles;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandchildren;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandchildren_in_law;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandnephews_nieces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandchild_in_law;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandchildren;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Nephews_and_nieces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Parents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Siblings;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Siblings_in_law;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Uncles_and_aunts;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Uncles_and_aunts_bm;

/** Extractable labels for family-part IDs, group headings and reference coefficients. */
final class FamilyPartLabels
{
   /**
    * translate family part names
    *
    * @param string $type (in lower case and using _)
    * @return string
    */
    public static function translateFamilyPart(string $type): string
    {
        return match ($type) {
            'great_grandparents' => I18N::translate('Great-grandparents'),
            'grandparents' => I18N::translate('Grandparents'),
            'grandaunts_uncles' => I18N::translate('Grandaunts and Granduncles'),
            'uncles_and_aunts' => I18N::translate('Uncles and Aunts'),
            'uncles_and_aunts_bm' => I18N::translate('Uncles and Aunts by marriage'),
            'parents' => I18N::translate('Parents'),
            'ex_partners_of_parents' => I18N::translate('Ex-partners of parents'),
            'parents_in_law' => I18N::translate('Parents-in-law'),
            'co_parents_in_law' => I18N::translate('Co-parents-in-law'),
            'partners' => I18N::translate('Partners'),
            'partner_chains' => I18N::translate('Partner network'),
            'godparents_witnesses' => I18N::translate('Godparents and witnesses'),
            'siblings' => I18N::translate('Siblings'),
            'siblings_in_law' => I18N::translate('Siblings-in-law'),
            'co_siblings_in_law' => I18N::translate('Co-siblings-in-law'),
            'cousins' => I18N::translate('Cousins'),
            'nephews_and_nieces' => I18N::translate('Nephews and Nieces'),
            'grandnephews_nieces' => I18N::translate('Grandnephews and Grandnieces'),
            'children' => I18N::translate('Children'),
            'children_in_law' => I18N::translate('Children-in-law'),
            'grandchildren' => I18N::translate('Grandchildren'),
            'great_grandchildren' => I18N::translate('Great-grandchildren'),
            'grandchildren_in_law' => I18N::translate('Grandchildren-in-law'),
            'great_grandchild_in_law' => I18N::translate('Great-grandchildren-in-law'),
            default                   => $type,
        };
    }

   /**
    * Translate family part names for use inside sentences.
    *
    * These strings intentionally differ from the heading labels above. Several
    * languages use different capitalization in headings and running text.
    *
    * @param string $type (in lower case and using _)
    * @return string
    */
    public static function translateFamilyPartSentenceObject(string $type): string
    {
        return match ($type) {
            'great_grandparents' => I18N::translateContext('Family part name in sentence', 'great-grandparents'),
            'grandparents' => I18N::translateContext('Family part name in sentence', 'grandparents'),
            'grandaunts_uncles' => I18N::translateContext('Family part name in sentence', 'grandaunts and granduncles'),
            'uncles_and_aunts' => I18N::translateContext('Family part name in sentence', 'uncles and aunts'),
            'uncles_and_aunts_bm' =>
                I18N::translateContext('Family part name in sentence', 'uncles and aunts by marriage'),
            'parents' => I18N::translateContext('Family part name in sentence', 'parents'),
            'ex_partners_of_parents' =>
                I18N::translateContext('Family part name in sentence', 'ex-partners of parents'),
            'parents_in_law' => I18N::translateContext('Family part name in sentence', 'parents-in-law'),
            'co_parents_in_law' => I18N::translateContext('Family part name in sentence', 'co-parents-in-law'),
            'partners' => I18N::translateContext('Family part name in sentence', 'partners'),
            'partner_chains' => I18N::translateContext('Family part name in sentence', 'partner networks'),
            'godparents_witnesses' =>
                I18N::translateContext('Family part name in sentence', 'godparents and witnesses'),
            'siblings' => I18N::translateContext('Family part name in sentence', 'siblings'),
            'siblings_in_law' => I18N::translateContext('Family part name in sentence', 'siblings-in-law'),
            'co_siblings_in_law' => I18N::translateContext('Family part name in sentence', 'co-siblings-in-law'),
            'cousins' => I18N::translateContext('Family part name in sentence', 'cousins'),
            'nephews_and_nieces' => I18N::translateContext('Family part name in sentence', 'nephews and nieces'),
            'grandnephews_nieces' =>
                I18N::translateContext('Family part name in sentence', 'grandnephews and grandnieces'),
            'children' => I18N::translateContext('Family part name in sentence', 'children'),
            'children_in_law' => I18N::translateContext('Family part name in sentence', 'children-in-law'),
            'grandchildren' => I18N::translateContext('Family part name in sentence', 'grandchildren'),
            'great_grandchildren' => I18N::translateContext('Family part name in sentence', 'great-grandchildren'),
            'grandchildren_in_law' => I18N::translateContext('Family part name in sentence', 'grandchildren-in-law'),
            'great_grandchild_in_law' =>
                I18N::translateContext('Family part name in sentence', 'great-grandchildren-in-law'),
            default                   => $type,
        };
    }

    /**
     * Translate comments used for the relationship coefficient badge.
     *
     * @param string $comment
     * @return string
     */
    public static function translateRelationshipCoefficientComment(string $comment): string
    {
        return match ($comment) {
            Great_grandparents::GROUP_GREATGRANDPARENTS_BIO => I18N::translate('Biological great-grandparents'),
            Grandparents::GROUP_GRANDPARENTS_BIO => I18N::translate('Biological grandparents'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_FULL_BIO =>
                I18N::translate('Biological full siblings of biological grandparents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_FULL_BIO =>
                I18N::translate('Biological full siblings of biological parents'),
            Parents::GROUP_PARENTS_BIO => I18N::translate('Biological parents'),
            Siblings::GROUP_SIBLINGS_FULL => I18N::translate('Biological full siblings'),
            Cousins::GROUP_COUSINS_FULL_BIO =>
                I18N::translate('Biological children of biological full siblings of biological parents'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_FULLSIBLING =>
                I18N::translate('Biological children of biological full siblings'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_FULL =>
                I18N::translate('Biological grandchildren of biological full siblings'),
            Children::GROUP_CHILDREN_BIO => I18N::translate('Biological children'),
            Grandchildren::GROUP_GRANDCHILDREN_BIO => I18N::translate('Biological grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIOLOGICAL =>
                I18N::translate('Biological great-grandchildren'),
            default                                                           => $comment,
        };
    }

    /**
     * Translate group names that may otherwise only occur as dynamic values.
     *
     * @param string $groupName
     * @return string
     */
    public static function translateGroupName(string $groupName): string
    {
        return self::greatGrandparentGroups($groupName)
            ?? self::grandparentGroups($groupName)
            ?? self::parentGroups($groupName)
            ?? self::siblingGroups($groupName)
            ?? self::childGroups($groupName)
            ?? self::descendantGroups($groupName)
            ?? $groupName;
    }

    private static function greatGrandparentGroups(string $groupName): ?string
    {
        return match ($groupName) {
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_BIO =>
                I18N::translate('Biological grandparents of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_BIO =>
                I18N::translate('Biological grandparents of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_BIO =>
                I18N::translate('Biological grandparents of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_STEPBIO =>
                I18N::translate('Stepparents of biological parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_STEPBIO =>
                I18N::translate('Stepparents of biological parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_STEPBIO =>
                I18N::translate('Stepparents of biological grandparent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_BIOSOCIAL =>
                I18N::translate('Social parents of biological parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_BIOSOCIAL =>
                I18N::translate('Social parents of biological parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_BIOSOCIAL =>
                I18N::translate('Social parents of biological grandparent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_STEP =>
                I18N::translate('Parents of stepparent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_STEP =>
                I18N::translate('Parents of stepparent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_STEP =>
                I18N::translate('Parents of stepparent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_STEP_STEP =>
                I18N::translate('Stepparents of stepparent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_STEP_STEP =>
                I18N::translate('Stepparents of stepparent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_STEP_STEP =>
                I18N::translate('Stepparents of stepparent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_SOCIAL =>
                I18N::translate('Parents of social parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_SOCIAL =>
                I18N::translate('Parents of social parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_SOCIAL =>
                I18N::translate('Parents of social parent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_SOCIAL_STEP =>
                I18N::translate('Stepparents of social parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_SOCIAL_STEP =>
                I18N::translate('Stepparents of social parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_SOCIAL_STEP =>
                I18N::translate('Stepparents of social parent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_STEP_PARENTS => I18N::translate('Grandparents of stepparent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_SOCIAL_PARENTS =>
                I18N::translate('Grandparents of social parent'),
            default => null,
        };
    }

    private static function grandparentGroups(string $groupName): ?string
    {
        return match ($groupName) {
            Grandparents::GROUP_GRANDPARENTS_FATHER_BIO => I18N::translate('Biological parents of father'),
            Grandparents::GROUP_GRANDPARENTS_MOTHER_BIO => I18N::translate('Biological parents of mother'),
            Grandparents::GROUP_GRANDPARENTS_U_BIO => I18N::translate('Biological parents of parent'),
            Grandparents::GROUP_GRANDPARENTS_FATHER_STEP => I18N::translate('Stepparents of father'),
            Grandparents::GROUP_GRANDPARENTS_MOTHER_STEP => I18N::translate('Stepparents of mother'),
            Grandparents::GROUP_GRANDPARENTS_U_STEP => I18N::translate('Stepparents of parent'),
            Grandparents::GROUP_GRANDPARENTS_STEP_PARENTS => I18N::translate('Parents of stepparent'),
            Grandparents::GROUP_GRANDPARENTS_FATHER_SOCIAL => I18N::translate('Social parents of father'),
            Grandparents::GROUP_GRANDPARENTS_MOTHER_SOCIAL => I18N::translate('Social parents of mother'),
            Grandparents::GROUP_GRANDPARENTS_U_SOCIAL => I18N::translate('Social parents of parent'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_FATHER => I18N::translate('Parents of social father'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_MOTHER => I18N::translate('Parents of social mother'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_PARENT => I18N::translate('Parents of social parent'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_FATHER_STEP => I18N::translate('Stepparents of social father'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_MOTHER_STEP => I18N::translate('Stepparents of social mother'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_PARENT_STEP => I18N::translate('Stepparents of social parent'),
            Grandparents::GROUP_GRANDPARENTS_STEP_PARENT_STEP => I18N::translate('Stepparents of stepparent'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_BIO_GRANDPARENT =>
                I18N::translate('Siblings and half siblings of biological grandparents'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_SOCIAL_GRANDPARENT =>
                I18N::translate('Siblings and half siblings of social grandparents'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_STEP_GRANDPARENT =>
                I18N::translate('Siblings and half siblings of stepgrandparents'),
            default => null,
        };
    }

    private static function parentGroups(string $groupName): ?string
    {
        return match ($groupName) {
            Parents::GROUP_PARENTS_BIO => I18N::translate('Biological parents'),
            Parents::GROUP_PARENTS_SOCIAL => I18N::translate('Social parents'),
            Parents::GROUP_PARENTS_SEALING => I18N::translate('Sealing parents'),
            Parents::GROUP_PARENTS_STEP => I18N::translate('Stepparents'),
            Ex_partners_of_parents::GROUP_EX_PARTNERS_BIOLOGICAL =>
                I18N::translate('Ex-partners of biological parents'),
            Ex_partners_of_parents::GROUP_EX_PARTNERS_STEP => I18N::translate('Ex-partners of stepparents'),
            Ex_partners_of_parents::GROUP_EX_PARTNERS_SOCIAL => I18N::translate('Ex-partners of social parents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_BIO_PARENT =>
                I18N::translate('Siblings and half siblings of biological parents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_SOCIAL_PARENT =>
                I18N::translate('Siblings and half siblings of social parents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_STEP_PARENT =>
                I18N::translate('Siblings and half siblings of stepparents'),
            Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_BIO_PARENT =>
                I18N::translate('Partners of siblings and half siblings of biological parents'),
            Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_SOCIAL_PARENT =>
                I18N::translate('Partners of siblings and half siblings of social parents'),
            Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_STEP_PARENT =>
                I18N::translate('Partners of siblings and half siblings of stepparents'),
            default => null,
        };
    }

    private static function siblingGroups(string $groupName): ?string
    {
        return match ($groupName) {
            Cousins::GROUP_COUSINS_FULL_FATHER => I18N::translate('Children of full siblings of father'),
            Cousins::GROUP_COUSINS_FULL_MOTHER => I18N::translate('Children of full siblings of mother'),
            Cousins::GROUP_COUSINS_FULL_U => I18N::translate('Children of full siblings of parent'),
            Cousins::GROUP_COUSINS_HALF_FATHER => I18N::translate('Children of half siblings of father'),
            Cousins::GROUP_COUSINS_HALF_MOTHER => I18N::translate('Children of half siblings of mother'),
            Cousins::GROUP_COUSINS_HALF_U => I18N::translate('Children of half siblings of parent'),
            Cousins::GROUP_COUSINS_FULL_SOCIAL => I18N::translate('Children of full siblings of social parents'),
            Cousins::GROUP_COUSINS_HALF_SOCIAL => I18N::translate('Children of half siblings of social parents'),
            Cousins::GROUP_COUSINS_FULL_STEP => I18N::translate('Children of full siblings of stepparents'),
            Cousins::GROUP_COUSINS_HALF_STEP => I18N::translate('Children of half siblings of stepparents'),
            Siblings::GROUP_SIBLINGS_FULL => I18N::translate('Full siblings'),
            Siblings::GROUP_SIBLINGS_HALF => I18N::translate('Half siblings'),
            Siblings::GROUP_SIBLINGS_SOCIAL => I18N::translate('Social siblings'),
            Siblings::GROUP_SIBLINGS_STEP => I18N::translate('Stepsiblings'),
            Siblings_in_law::GROUP_SIBLINGSINLAW_SIBOFP => I18N::translate('Siblings of partners'),
            Siblings_in_law::GROUP_SIBLINGSINLAW_POFSIB => I18N::translate('Partners of siblings'),
            Co_siblings_in_law::GROUP_COSIBLINGSINLAW_SIBPARSIB => I18N::translate('Siblings of siblings-in-law'),
            Co_siblings_in_law::GROUP_COSIBLINGSINLAW_PARSIBPAR => I18N::translate('Partners of siblings-in-law'),
            default => null,
        };
    }

    private static function childGroups(string $groupName): ?string
    {
        return match ($groupName) {
            Children::GROUP_CHILDREN_BIO => I18N::translate('Biological children'),
            Children::GROUP_CHILDREN_SOCIAL => I18N::translate('Social children'),
            Children::GROUP_CHILDREN_SEALING => I18N::translate('Children linked by sealing'),
            Children::GROUP_CHILDREN_STEP => I18N::translate('Stepchildren'),
            Children_in_law::GROUP_CHILDRENINLAW_BIO => I18N::translate('Partners of biological children'),
            Children_in_law::GROUP_CHILDRENINLAW_SOCIAL => I18N::translate('Partners of social children'),
            Children_in_law::GROUP_CHILDRENINLAW_STEP => I18N::translate('Partners of stepchildren'),
            Co_parents_in_law::GROUP_COPARENTSINLAW_BIO => I18N::translate('Parents-in-law of biological children'),
            Co_parents_in_law::GROUP_COPARENTSINLAW_STEP => I18N::translate('Parents-in-law of stepchildren'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING => I18N::translate('Children of siblings'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_PARTNER_SIBLING => I18N::translate('Siblings\' stepchildren'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING_PARTNER =>
                I18N::translate('Children of siblings of partners'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD => I18N::translate('Children of nephews and nieces'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD =>
                I18N::translate('Social children of nephews and nieces'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_STEPCHILD =>
                I18N::translate('Stepchildren of nephews and nieces'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_SIBLING =>
                I18N::translate('Children of nephews and nieces from the sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD_SIBLING =>
                I18N::translate('Social children of nephews and nieces from the sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_STEP_SIBLING =>
                I18N::translate('Children of nephews and nieces from the step-sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD_STEP_SIBLING =>
                I18N::translate('Social children of nephews and nieces from the step-sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_SIBLING_PARTNER =>
                I18N::translate('Children of nephews and nieces from the partners\' sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD_SIBLING_PARTNER =>
                I18N::translate('Social children of nephews and nieces from the partners\' sibling line'),
            Godparents_witnesses::GROUP_LINKED_PERSONS =>
                I18N::translate('Godparents, witnesses, and other linked persons'),
            default => null,
        };
    }

    private static function descendantGroups(string $groupName): ?string
    {
        return match ($groupName) {
            Grandchildren::GROUP_GRANDCHILDREN_BIO => I18N::translate('Biological grandchildren'),
            Grandchildren::GROUP_GRANDCHILDREN_CHILD_SOCIAL => I18N::translate('Children of social children'),
            Grandchildren::GROUP_GRANDCHILDREN_SOCIAL_CHILD => I18N::translate('Social children of children'),
            Grandchildren::GROUP_GRANDCHILDREN_STEP_CHILD => I18N::translate('Stepchildren of children'),
            Grandchildren::GROUP_GRANDCHILDREN_CHILD_STEP => I18N::translate('Children of stepchildren'),
            Grandchildren::GROUP_GRANDCHILDREN_STEP_STEP => I18N::translate('Stepchildren of stepchildren'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_BIO =>
                I18N::translate('Partners of biological grandchildren'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_SOCIAL_CHILD =>
                I18N::translate('Partners of social children of children'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_STEP_CHILD =>
                I18N::translate('Partners of stepchildren of children'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_CHILD_STEP =>
                I18N::translate('Partners of children of stepchildren'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_STEP_STEP =>
                I18N::translate('Partners of stepchildren of stepchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIOLOGICAL =>
                I18N::translate('Biological great-grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIO =>
                I18N::translate('Children of biological grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_SOCIAL_CHILD =>
                I18N::translate('Social children of grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_CHILD_SOCIAL =>
                I18N::translate('Children of social grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_CHILD_STEP =>
                I18N::translate('Children of stepgrandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_STEP => I18N::translate('Stepchildren of grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_STEP_SOCIAL =>
                I18N::translate('Stepchildren of social grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_STEP_STEP =>
                I18N::translate('Stepchildren of stepgrandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_BIO =>
                I18N::translate('Partners of biological great-grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_SOCIAL_CHILD =>
                I18N::translate('Partners of social children of grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_CHILD_SOCIAL =>
                I18N::translate('Partners of children of social grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_CHILD_STEP =>
                I18N::translate('Partners of children of stepgrandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_STEP =>
                I18N::translate('Partners of stepchildren of grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_STEP_SOCIAL =>
                I18N::translate('Partners of stepchildren of social grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_STEP_STEP =>
                I18N::translate('Partners of stepchildren of stepgrandchildren'),
            default => null,
        };
    }

    /**
     * Translate the known date range with enough context for languages that
     * need different prepositions for years, full dates, and today.
     *
     * @param string      $startDate
     * @param string|null $startDateType year|date
     * @param string|null $endDate
     * @param string|null $endDateType year|date|today
     * @return string
     */
    public static function translateKnownDateRange(
        string $startDate,
        ?string $startDateType,
        ?string $endDate,
        ?string $endDateType
    ): string {
        return match ($startDateType . '-' . $endDateType) {
            'year-today' =>
                I18N::translateContext(
                    'Date range: year to today',
                    'The known dates range from %1$s to today.',
                    $startDate,
                ),
            'date-today' =>
                I18N::translateContext(
                    'Date range: date to today',
                    'The known dates range from %1$s to today.',
                    $startDate,
                ),
            'year-year' =>
                I18N::translateContext(
                    'Date range: year to year',
                    'The known dates range from %1$s to %2$s.',
                    $startDate,
                    $endDate,
                ),
            'year-date' =>
                I18N::translateContext(
                    'Date range: year to date',
                    'The known dates range from %1$s to %2$s.',
                    $startDate,
                    $endDate,
                ),
            'date-year' =>
                I18N::translateContext(
                    'Date range: date to year',
                    'The known dates range from %1$s to %2$s.',
                    $startDate,
                    $endDate,
                ),
            'date-date' =>
                I18N::translateContext(
                    'Date range: date to date',
                    'The known dates range from %1$s to %2$s.',
                    $startDate,
                    $endDate,
                ),
            default =>
                I18N::translateContext(
                    'Date range: date to date',
                    'The known dates range from %1$s to %2$s.',
                    $startDate,
                    $endDate ?? MoreI18N::xlate('today'),
                ),
        };
    }
}
