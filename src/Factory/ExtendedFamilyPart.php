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

use Fisharebest\Webtrees\Date;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonEvents;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\PartnershipChronology;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns\TraversesParentFamilies;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns\FindsSiblings;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns\FindsStepparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns\BuildsAncestorBranches;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Factory\Concerns\BuildsFamilyPartGroups;

/**
 * abstract class ExtendedFamilyPart
 *
 * data and methods for extended family parts (like grandparents, partners, children, cousins, ...)
 */
abstract class ExtendedFamilyPart
{
    use TraversesParentFamilies;
    use FindsSiblings;
    use FindsStepparents;
    use BuildsAncestorBranches;
    use BuildsFamilyPartGroups;

    public const STEP_PARENT_CONCEPT_STRICT  = 'strict';
    public const STEP_PARENT_CONCEPT_RELAXED = 'relaxed';

    // ------------ definition of data structures

    /**
     * @var object $efpObject common data structure for all extended family parts
     *                        there are additional specific data structures for each extended family part
     *
     *  ->groups                        array<string|int,FamilyPartGroup> (except partner_chains)
     *  ->chains                        object          // only used for extended family part "partner_chains"
     *  ->counts                        FamilyPartCounts
     *  ->partName                      string
     */
    protected object $efpObject;

    /**
     * @var Individual $proband
     */
    protected Individual $proband;

    /**
     * @var int $placeFormat selected format for event places
     */
    protected int $placeFormat;

    protected PlaceDisplayConfig $placeDisplay;

    /**
     * @var string $stepParentConcept selected interpretation of stepparent relationships
     */
    protected string $stepParentConcept;

    /**
     * construct extended family part
     *
     * @param Individual $proband
     * @param string $filterOption
     * @param int $placeFormat
     * @param string $stepParentConcept
     */
    public function __construct(
        Individual $proband,
        string $filterOption,
        int $placeFormat = PlaceAbbreviation::OPTION_FULL_PLACE_NAME,
        string $stepParentConcept = self::STEP_PARENT_CONCEPT_STRICT,
        ?PlaceDisplayConfig $placeDisplay = null
    )
    {
        $this->placeFormat = $placeFormat;
        $this->placeDisplay = $placeDisplay ?? PersonEvents::currentPlaceDisplay();
        PersonEvents::setCurrentPlaceDisplay($this->placeDisplay);
        $this->stepParentConcept = $stepParentConcept === self::STEP_PARENT_CONCEPT_RELAXED
            ? self::STEP_PARENT_CONCEPT_RELAXED
            : self::STEP_PARENT_CONCEPT_STRICT;
        $this->initialize($proband);
        $this->addEfpMembers();
        $this->filterAndAddCounters($filterOption);
    }

    /**
     * initialize part of extended family
     * object contains arrays of individuals or families and several counter values
     *
     * @param Individual $proband
     */
    private function initialize(Individual $proband)
    {
        $this->proband = $proband;

        $this->efpObject = (object)[];
        $this->efpObject->groups                = [];             // not used for extended family part "partner_chains"
        $this->efpObject->unkonownCount         = 0;
        $this->setFamilyPartCounts($this->efpObject, new FamilyPartCounts());
        $this->efpObject->partName              = $this->getClassName();
        $this->efpObject->chains                = (object)[];     // only used for extended family part "partner_chains"
    }

    /**
     * get extended family part object
     *
     * @return object
     */
    public function getEfpObject(): object
    {
        return $this->efpObject;
    }

    /**
     * get proband object
     *
     * @return Individual
     */
    public function getProband(): Individual
    {
        return $this->proband;
    }

    /**
     * get name of this class (without namespace)
     *
     * @return string
     */
    private function getClassName(): string
    {
        return strtolower(substr(strrchr(get_class($this), '\\'), 1));
    }

    /**
     * find members of this specific extended family part (has to be implemented for each extended family part)
     */
    abstract protected function addEfpMembers();

    /**
     * Filter and add counters; concrete family parts may override their specific behavior.
     */
    protected function filterAndAddCounters($filterOption)
    {
        $this->filterAndAddCountersToFamilyPartObject($filterOption);
    }

    /**
     * Return the earliest known end date of a partner family.
     *
     * @param Family $family
     * @return Date|null
     */
    protected function partnerFamilyEndDate(Family $family): ?Date
    {
        return (new PartnershipChronology())->endDate($family);
    }

    /**
     * Return the earliest known beginning of a partner family.
     *
     * Engagement, marriage, and dated non-marital partnership/status records
     * are valid indications that a partnership had started. In particular,
     * Vesta-style ``1 _NMR / 2 DATE ...`` and ``1 _STAT / 2 DATE ...``
     * records are accepted.
     * Unknown dates remain unknown.
     *
     * @param Family $family
     * @return Date|null
     */
    protected function partnerFamilyStartDate(Family $family): ?Date
    {
        return (new PartnershipChronology())->startDate($family);
    }

    /**
     * Check whether a partner's family clearly ended before the child's birth.
     *
     * @param Individual       $child
     * @param IndividualFamily $partner
     * @return bool
     */
    protected function isExPartnerBeforeChildBirth(Individual $child, IndividualFamily $partner): bool
    {
        return $this->partnerFamilyEndedBeforeChildBirth($child, $partner->getFamily());
    }

    /**
     * Check whether a partner family ended before a role began.
     *
     * @param Date|null $roleStartDate
     * @param IndividualFamily $partner
     * @return bool
     */
    protected function isExPartnerBeforeDate(?Date $roleStartDate, IndividualFamily $partner): bool
    {
        $family = $partner->getFamily();
        if (!$family instanceof Family || !$roleStartDate instanceof Date || !$roleStartDate->isOK()) {
            return false;
        }

        $endDate = $this->partnerFamilyEndDate($family);

        return $endDate instanceof Date && $endDate->isOK() && Date::compare($endDate, $roleStartDate) < 0;
    }

    /**
     * Check whether a partner family clearly ended before the child's birth.
     *
     * Unknown dates are deliberately not treated as an ended partnership.
     *
     * @param Individual   $child
     * @param Family|null  $family
     * @return bool
     */
    protected function partnerFamilyEndedBeforeChildBirth(Individual $child, ?Family $family): bool
    {
        $birthDate = $child->getBirthDate();

        if (!$family instanceof Family || !$birthDate->isOK()) {
            return false;
        }

        $endDate = $this->partnerFamilyEndDate($family);

        return $endDate instanceof Date && $endDate->isOK() && Date::compare($endDate, $birthDate) < 0;
    }
}
