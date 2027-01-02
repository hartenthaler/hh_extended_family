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

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Settings;

use Hartenthaler\Webtrees\Module\ExtendedFamily\Children;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Cousins;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandaunts_uncles;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandchildren;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandnephews_nieces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandchildren;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Nephews_and_nieces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Parents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Siblings;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Uncles_and_aunts;

/** Canonical family-part IDs, default order, generations and reference coefficients. */
final class FamilyPartRegistry
{
    /**
     * get parameters for the used extended family parts like relationship coefficients and generation shift
     *
     * @return array<string,array<string,int|float|string>>
     */
    public static function getFamilyPartParameters(): array
    {
        return [
            'great_grandparents' => [
                'generation' => +3,
                'relationshipCoefficient' => 0.125,
                'relationshipCoefficientComment' => Great_grandparents::GROUP_GREATGRANDPARENTS_BIO,
            ],
            'grandparents' => [
                'generation' => +2,
                'relationshipCoefficient' => 0.25,
                'relationshipCoefficientComment' => Grandparents::GROUP_GRANDPARENTS_BIO,
            ],
            'grandaunts_uncles' => [
                'generation' => +2,
                'relationshipCoefficient' => 0.125,
                'relationshipCoefficientComment' => Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_FULL_BIO,
            ],
            'uncles_and_aunts' => [
                'generation' => +1,
                'relationshipCoefficient' => 0.25,
                'relationshipCoefficientComment' => Uncles_and_aunts::GROUP_UNCLEAUNT_FULL_BIO,
            ],
            'uncles_and_aunts_bm'    => ['generation' => +1, 'relationshipCoefficient' => 0],
            'parents' => [
                'generation' => +1,
                'relationshipCoefficient' => 0.5,
                'relationshipCoefficientComment' => Parents::GROUP_PARENTS_BIO,
            ],
            'ex_partners_of_parents' => ['generation' => +1, 'relationshipCoefficient' => 0],
            'parents_in_law'         => ['generation' => +1, 'relationshipCoefficient' => 0],
            'co_parents_in_law'      => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'partners'               => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'partner_chains'         => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'siblings' => [
                'generation' =>  0,
                'relationshipCoefficient' => 0.5,
                'relationshipCoefficientComment' => Siblings::GROUP_SIBLINGS_FULL,
            ],
            'siblings_in_law'        => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'co_siblings_in_law'     => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'cousins' => [
                'generation' =>  0,
                'relationshipCoefficient' => 0.125,
                'relationshipCoefficientComment' => Cousins::GROUP_COUSINS_FULL_BIO,
            ],
            'children' => [
                'generation' => -1,
                'relationshipCoefficient' => 0.5,
                'relationshipCoefficientComment' => Children::GROUP_CHILDREN_BIO,
            ],
            'children_in_law'        => ['generation' => -1, 'relationshipCoefficient' => 0],
            'nephews_and_nieces' => [
                'generation' => -1,
                'relationshipCoefficient' => 0.25,
                'relationshipCoefficientComment' => Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_FULLSIBLING,
            ],
            'grandnephews_nieces' => [
                'generation' => -2,
                'relationshipCoefficient' => 0.125,
                'relationshipCoefficientComment' => Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_FULL,
            ],
            'grandchildren' => [
                'generation' => -2,
                'relationshipCoefficient' => 0.25,
                'relationshipCoefficientComment' => Grandchildren::GROUP_GRANDCHILDREN_BIO,
            ],
            'grandchildren_in_law'   => ['generation' => -2, 'relationshipCoefficient' => 0],
            'great_grandchildren' => [
                'generation' => -3,
                'relationshipCoefficient' => 0.125,
                'relationshipCoefficientComment' => Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIOLOGICAL,
            ],
            'great_grandchild_in_law' => ['generation' => -3, 'relationshipCoefficient' => 0],
            'godparents_witnesses'   => ['generation' =>  0, 'relationshipCoefficient' => 0],
       ];
    }

    /**
     * list of parts of extended family
     *
     * @return array<int,string>
     */
    public static function listFamilyParts(): array
    {
        return array_keys(self::getFamilyPartParameters());
    }

    /**
     * Coarse administrative degree per family part.
     *
     * This value is used only as a selection aid in the control panel. It is not
     * the exact person-level distance that may later be stored per individual.
     *
     * @return array<string,int>
     */
    public static function getFamilyPartDegrees(): array
    {
        return [
            'parents'                => 1,
            'children'               => 1,
            'siblings'               => 1,
            'partners'               => 1,
            'grandparents'           => 2,
            'grandchildren'          => 2,
            'uncles_and_aunts'       => 2,
            'nephews_and_nieces'     => 2,
            'grandnephews_nieces'    => 3,
            'parents_in_law'         => 2,
            'ex_partners_of_parents' => 2,
            'children_in_law'        => 2,
            'siblings_in_law'        => 2,
            // this is used for the admin selection of family parts only, not for the members in a partner network
            'partner_chains'         => 2,
            'great_grandparents'     => 3,
            'grandaunts_uncles'     => 3,
            'great_grandchildren'    => 3,
            'cousins'                => 3,
            'uncles_and_aunts_bm'    => 3,
            'co_parents_in_law'      => 3,
            'co_siblings_in_law'     => 3,
            'grandchildren_in_law'   => 3,
            'great_grandchild_in_law' => 4,
            'godparents_witnesses'   => 9,
        ];
    }
}
