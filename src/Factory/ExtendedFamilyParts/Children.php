<?php
/*
 * webtrees - extended family parts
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

/**
 * class Children
 *
 * data and methods for extended family part "children"
 */
class Children extends ExtendedFamilyPart
{
    public const GROUP_CHILDREN_BIO    = 'Biological children';
    public const GROUP_CHILDREN_SOCIAL = 'Social children';
    public const GROUP_CHILDREN_STEP   = 'Stepchildren';
    public const GROUP_CHILDREN_SEALING = 'Children linked by sealing';

    /**
     * @var object $_efpObject data structure for this extended family part
     *
     * common:
     *  ->groups[]                      array
     *  ->counts                        FamilyPartCounts
     *  ->partName                      string
     *
     * special for this extended family part:
     *  ->groups[]->entries[]           array of GroupEntry (index of groups is groupName)
     *            ->groupName           string
     */

    /**
     * Find members for this specific extended family part and modify $this->efpObject
     */
    protected function addEfpMembers()
    {
        foreach ($this->getProband()->spouseFamilies() as $family1) {                           // Gen  0 F
            foreach ($this->childrenInFamily($family1, true) as $child) {                  // Gen -1 P
                if ($this->childFamilyPedigreeType($child, $family1) === PedigreeLinkageType::VALUE_SEALING) {
                    $this->addIndividualToFamily(new IndividualFamily($child, $family1), self::GROUP_CHILDREN_SEALING);
                } elseif ($this->isSocialChildInFamily($child, $family1)) {
                    $this->addIndividualToFamily(new IndividualFamily($child, $family1), self::GROUP_CHILDREN_SOCIAL);
                } else {
                    $this->addIndividualToFamily(new IndividualFamily($child, $family1), self::GROUP_CHILDREN_BIO);
                }
            }
        }
        foreach ($this->getProband()->spouseFamilies() as $family1) {                           // Gen  0 F
            foreach ($family1->spouses() as $spouse1) {                                         // Gen  0 P
                foreach ($spouse1->spouseFamilies() as $family2) {                              // Gen  0 F
                    foreach ($this->childrenInFamily($family2) as $child) {                                  // Gen -1 P
                        $this->addIndividualToFamily(new IndividualFamily($child, $family2), self::GROUP_CHILDREN_STEP);
                    }
                }
            }
        }
    }
}
