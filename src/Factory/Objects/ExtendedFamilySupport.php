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
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Http\Controllers\FamilyPage;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\PlainText;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatus;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatusResolver;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;

// string functions
use function e;
use function class_exists;
use function method_exists;
use function strip_tags;
use function str_replace;
use function strtolower;
use function str_contains;  // will be added in PHP 8.0, at the moment part of the framework
use function trim;
use function preg_match;
use function mb_substr;

// array functions
use function in_array;
use function array_filter;
use function array_unique;
use function usort;

/**
 * class ExtendedFamilySupport
 *
 * static support methods for extended family
 */
class ExtendedFamilySupport
{
    private static ?PlaceDisplayConfig $currentPlaceDisplay = null;

    public static function setCurrentPlaceDisplay(PlaceDisplayConfig $placeDisplay): void
    {
        self::$currentPlaceDisplay = $placeDisplay;
    }

    public static function currentPlaceDisplay(): PlaceDisplayConfig
    {
        return self::$currentPlaceDisplay ?? new PlaceDisplayConfig();
    }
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

    public static function individualName(Individual $person): string
    {
        if (!self::canShowIndividualName($person)) {
            return MoreI18N::xlate('Private');
        }

        return $person->fullName();
    }

    public static function individualLink(Individual $person, string $title = ''): string
    {
        $name = self::individualName($person);

        if (self::canLinkIndividual($person)) {
            $titleAttribute = $title === '' ? '' : ' title="' . e($title) . '"';

            return '<a href="' . e($person->url()) . '"' . $titleAttribute . '>' . $name . '</a>';
        }

        return $name;
    }

    public static function canLinkIndividual(Individual $person): bool
    {
        return $person->canShow() && self::hasVisibleNameFacts($person);
    }

    public static function canShowIndividualName(Individual $person): bool
    {
        return $person->canShowName() && self::hasVisibleNameFacts($person);
    }

    private static function hasVisibleNameFacts(Individual $person): bool
    {
        $allNameFacts = $person->facts(['NAME'], false, WebtreesCompatibility::hiddenAccessLevel());

        if ($allNameFacts->isEmpty()) {
            return true;
        }

        foreach ($allNameFacts as $fact) {
            if (!$fact->canShow()) {
                return false;
            }
        }

        return true;
    }

    public static function familyName(Family $family): string
    {
        $names = [];
        $allNamesVisible = true;
        foreach ($family->spouses(WebtreesCompatibility::hiddenAccessLevel()) as $spouse) {
            $names[] = self::individualName($spouse);
            $allNamesVisible = $allNamesVisible && self::canShowIndividualName($spouse);
        }

        if ($allNamesVisible) {
            return $family->fullName();
        }

        while (count($names) < 2) {
            $names[] = MoreI18N::xlateContext('Unknown given name', '…') . ' ' . MoreI18N::xlateContext('Unknown surname', '…');
        }

        return implode(' + ', $names);
    }

    public static function recordName(Individual|Family $record): string
    {
        return $record instanceof Individual ? self::individualName($record) : self::familyName($record);
    }

    public static function recordLink(Individual|Family $record): string
    {
        if ($record instanceof Individual) {
            return self::individualLink($record);
        }

        $name = self::familyName($record);
        if (!$record->canShow()) {
            return $name;
        }

        // A visible family remains navigable when a spouse's name is masked.
        // Generate the official route without the optional name-bearing slug;
        // never call Family::url() in this case.
        foreach ($record->spouses(WebtreesCompatibility::hiddenAccessLevel()) as $spouse) {
            if (!self::canShowIndividualName($spouse)) {
                $url = \route(FamilyPage::class, ['tree' => $record->tree()->name(), 'xref' => $record->xref()]);
                return '<a href="' . e($url) . '">' . $name . '</a>';
            }
        }

        return '<a href="' . e($record->url()) . '">' . $name . '</a>';
    }

    /**
     * GEDCOM assembled only from facts visible to the current user. This does
     * not override webtrees relationship-navigation preferences.
     */
    public static function visibleGedcom(GedcomRecord $record): string
    {
        if (!$record->canShow()) {
            return '';
        }

        $gedcom = explode("\n", $record->gedcom(), 2)[0];
        foreach ($record->facts() as $fact) {
            $gedcom .= "\n" . $fact->gedcom();
        }

        return $gedcom;
    }

    public static function partnerInFamilyLink(Family $family, Individual $person): string
    {
        foreach ($family->spouses() as $spouse) {
            if ($spouse->xref() !== $person->xref()) {
                return self::individualLink($spouse);
            }
        }

        return self::familyName($family);
    }

    /**
     * get parameters for the used extended family parts like relationship coefficients and generation shift
     *
     * @return array<string,array<string,int|string>>
     */
    public static function getFamilyPartParameters(): array // new elements can be added, but not changed or deleted
                                                            // names of elements have to be shorter than 25 characters
                                                            // this sequence is the default order of family parts
    {
        return [
            'great_grandparents'     => ['generation' => +3, 'relationshipCoefficient' => 0.125, 'relationshipCoefficientComment' => Great_grandparents::GROUP_GREATGRANDPARENTS_BIO],
            'grandparents'           => ['generation' => +2, 'relationshipCoefficient' => 0.25,  'relationshipCoefficientComment' => Grandparents::GROUP_GRANDPARENTS_BIO],
            'grandaunts_uncles'      => ['generation' => +2, 'relationshipCoefficient' => 0.125, 'relationshipCoefficientComment' => Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_FULL_BIO],
            'uncles_and_aunts'       => ['generation' => +1, 'relationshipCoefficient' => 0.25,  'relationshipCoefficientComment' => Uncles_and_aunts::GROUP_UNCLEAUNT_FULL_BIO],
            'uncles_and_aunts_bm'    => ['generation' => +1, 'relationshipCoefficient' => 0],
            'parents'                => ['generation' => +1, 'relationshipCoefficient' => 0.5,   'relationshipCoefficientComment' => Parents::GROUP_PARENTS_BIO],
            'ex_partners_of_parents' => ['generation' => +1, 'relationshipCoefficient' => 0],
            'parents_in_law'         => ['generation' => +1, 'relationshipCoefficient' => 0],
            'co_parents_in_law'      => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'partners'               => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'partner_chains'         => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'siblings'               => ['generation' =>  0, 'relationshipCoefficient' => 0.5,   'relationshipCoefficientComment' => Siblings::GROUP_SIBLINGS_FULL],
            'siblings_in_law'        => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'co_siblings_in_law'     => ['generation' =>  0, 'relationshipCoefficient' => 0],
            'cousins'                => ['generation' =>  0, 'relationshipCoefficient' => 0.125, 'relationshipCoefficientComment' => Cousins::GROUP_COUSINS_FULL_BIO],
            'children'               => ['generation' => -1, 'relationshipCoefficient' => 0.5,   'relationshipCoefficientComment' => Children::GROUP_CHILDREN_BIO],
            'children_in_law'        => ['generation' => -1, 'relationshipCoefficient' => 0],
            'nephews_and_nieces'     => ['generation' => -1, 'relationshipCoefficient' => 0.25,  'relationshipCoefficientComment' => Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_FULLSIBLING],
            'grandnephews_nieces'    => ['generation' => -2, 'relationshipCoefficient' => 0.125, 'relationshipCoefficientComment' => Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_FULL],
            'grandchildren'          => ['generation' => -2, 'relationshipCoefficient' => 0.25,  'relationshipCoefficientComment' => Grandchildren::GROUP_GRANDCHILDREN_BIO],
            'grandchildren_in_law'   => ['generation' => -2, 'relationshipCoefficient' => 0],
            'great_grandchildren'    => ['generation' => -3, 'relationshipCoefficient' => 0.125, 'relationshipCoefficientComment' => Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIOLOGICAL],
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
            'partner_chains'         => 2,    // this is used for the admin selection of family parts only, not for the members in a partner network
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

        $generation = ExtendedFamilySupport::getFamilyPartParameters()[$efp]['generation'];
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
        return I18N::translate('Sosa') . ' ' . implode(', ', array_map(static fn (int $number): string => I18N::number($number), $sosaNumbers));
    }

    /**
     * Get how an individual is related to the proband using Vesta, if available.
     *
     * @return bool
     */
    public static function relationshipNamesAvailable(): bool
    {
        static $available = null;

        if ($available !== null) {
            return $available;
        }

        if (!class_exists('\Vesta\VestaUtils', true)) {
            $available = false;

            return $available;
        }

        try {
            $relationshipService = \Vesta\VestaUtils::get(\Fisharebest\Webtrees\Services\RelationshipService::class);

            $available = method_exists($relationshipService, 'getCloseRelationshipName');

            return $available;
        } catch (\Throwable) {
            $available = false;

            return $available;
        }
    }

    /**
     * Get how an individual is related to the proband using Vesta, if available.
     *
     * @param Individual $individual
     * @param Individual $proband
     * @return string
     */
    public static function relationshipNameToProband(Individual $individual, Individual $proband): string
    {
        static $relationshipNames = [];

        if ($individual->xref() === $proband->xref() || !self::relationshipNamesAvailable()) {
            return '';
        }

        $cacheKey = $proband->tree()->name() . ':' . $proband->xref() . ':' . $individual->xref();

        if (isset($relationshipNames[$cacheKey])) {
            return $relationshipNames[$cacheKey];
        }

        try {
            $relationshipService = \Vesta\VestaUtils::get(\Fisharebest\Webtrees\Services\RelationshipService::class);

            if (!method_exists($relationshipService, 'getCloseRelationshipName')) {
                return '';
            }

            $relationshipNames[$cacheKey] = trim(PlainText::fromHtml(
                $relationshipService->getCloseRelationshipName($proband, $individual)));

            return $relationshipNames[$cacheKey];
        } catch (\Throwable) {
            $relationshipNames[$cacheKey] = '';

            return '';
        }
    }

    /**
     * Generate a fact summary using the configured place format.
     *
     * @param Fact $event
     * @param int $placeFormat
     * @return string
     */
    public static function eventSummary(Fact $event, PlaceDisplayConfig|int $placeDisplay): string
    {
        $summary = $event->summary();
        if (is_int($placeDisplay)) {
            $placeDisplay = new PlaceDisplayConfig([PlaceDisplayConfig::SOURCE_PLAC], $placeDisplay);
        }

        $places = self::eventPlaces($event, $placeDisplay);
        $shortPlace = $event->place()->shortName();
        $gov = '';
        if (($placeDisplay->uses(PlaceDisplayConfig::SOURCE_GOV_HISTORICAL)
            || $placeDisplay->uses(PlaceDisplayConfig::SOURCE_GOV_CURRENT))
            && $placeDisplay->module !== '' && $event->canShow() && !$event->isPendingDeletion()) {
            $record = $event->record();
            $type = $record instanceof Individual ? 'individual' : ($record instanceof Family ? 'family' : '');
            if ($type !== '') {
                $url = route('module', ['module' => $placeDisplay->module,
                    'action' => 'GovPlace', 'tree' => $record->tree()->name(), 'xref' => $record->xref(),
                    'type' => $type, 'fact' => $event->id()]);
                $prefix = $places !== [] ? ' | ' : ($shortPlace === '' ? ' — ' : '');
                $gov = '<span class="hh-extended-family-gov-place" data-gov-url="' . e($url)
                    . '" data-gov-prefix="' . e($prefix) . '" data-gov-error="'
                    . e(I18N::translate('GOV hierarchy is not available.')) . '" aria-live="polite"></span>';
            }
        }

        $place = implode(' | ', $places);
        $renderedPlace = ($place === '' ? '' : '<span class="ut">' . e($place) . '</span>') . $gov;

        if ($shortPlace !== '') {
            if ($renderedPlace === '' && str_contains($summary, ' — ' . $shortPlace)) {
                return str_replace(' — ' . $shortPlace, '', $summary);
            }
            return str_replace($shortPlace, $renderedPlace, $summary);
        }

        if ($renderedPlace === '') {
            return $summary;
        }
        $insertion = ($place === '' ? '' : ' — ') . $renderedPlace;
        return preg_match('/<\/span><\/div>$/', $summary)
            ? (string) preg_replace('/<\/span><\/div>$/', $insertion . '</span></div>', $summary, 1)
            : $summary . $insertion;
    }

    /**
     * Render the value of a fact without repeating its fact label.
     *
     * The surrounding person box supplies labels such as "Last occupation"
     * or "Marriage", so the label generated by Fact::summary() is redundant.
     */
    public static function eventDetailsSummary(Fact $event, PlaceDisplayConfig|int $placeDisplay): string
    {
        $summary = self::eventSummary($event, $placeDisplay);

        return (string) preg_replace(
            '/^<div\\b[^>]*><span class="label">.*?<\\/span>.*?(<span class="field"[^>]*>.*<\\/span>)<\\/div>$/s',
            '$1',
            $summary
        );
    }

    /**
     * Render the birth/death summaries used in person boxes.
     *
     * A dated BIRT event always wins. When enabled, a dated CHR or BAPM event
     * is used if no dated BIRT event exists. The fallback is marked separately
     * so that it is not mistaken for a recorded birth date.
     */
    public static function personVitalEventsSummary(
        Individual $individual,
        PlaceDisplayConfig $placeDisplay,
        bool $useBaptismAsBirthFallback,
        string $baptismFallbackPriority
    ): string {
        $summary = '';
        $birth = self::birthFactForDisplay($individual, $useBaptismAsBirthFallback, $baptismFallbackPriority);

        if ($birth instanceof Fact) {
            $birthSummary = self::eventSummary($birth, $placeDisplay);
            if ($birth->tag() !== 'INDI:BIRT') {
                $birthSummary = '<span class="hh-extended-family-birth-fallback" title="' . e(I18N::translate('Baptismal date shown as birth date')) . '">' . $birthSummary . '</span>';
            }
            $summary .= $birthSummary;
        }

        $death = $individual->facts(['DEAT'])->first();
        if ($death instanceof Fact) {
            $summary .= self::eventSummary($death, $placeDisplay);
        }

        return $summary;
    }

    /**
     * Render the compact lifespan with the same baptismal fallback as the
     * enriched person-box design.
     */
    public static function personLifespan(
        Individual $individual,
        bool $useBaptismAsBirthFallback,
        string $baptismFallbackPriority
    ): string {
        $birth = self::birthFactForDisplay($individual, $useBaptismAsBirthFallback, $baptismFallbackPriority);
        if (!$birth instanceof Fact || $birth->tag() === 'INDI:BIRT') {
            return $individual->lifespan();
        }

        $birthPlace = strip_tags($birth->place()->shortName());
        $deathPlace = strip_tags($individual->getDeathPlace()->shortName());
        $birthDate = "\u{2068}" . strip_tags($birth->date()->display()) . "\u{2069}";
        $deathDate = "\u{2068}" . strip_tags($individual->getDeathDate()->display()) . "\u{2069}";
        $birthYear = $birth->date()->minimumDate()->format('%Y');
        $deathYear = $individual->getDeathDate()->maximumDate()->format('%Y');

        if ($birthYear === '') {
            $birthYear = I18N::translate('…');
        }
        if ($deathYear === '' && $individual->isDead()) {
            $deathYear = I18N::translate('…');
        }

        $birthTitle = I18N::translate('Baptismal date shown as birth date') . ' ' . $birthPlace . ' ' . $birthDate;
        $birthSpan = '<span class="hh-extended-family-birth-fallback" title="' . e($birthTitle) . '">' . $birthYear . '</span>';
        $deathSpan = '<span title="' . e($deathPlace . ' ' . $deathDate) . '">' . $deathYear . '</span>';

        return MoreI18N::xlate('%1$s–%2$s', $birthSpan, $deathSpan);
    }

    private static function birthFactForDisplay(Individual $individual, bool $useBaptismAsBirthFallback, string $baptismFallbackPriority): ?Fact
    {
        $birth = $individual->facts(['BIRT'])->first();
        if ($birth instanceof Fact && $birth->date()->isOK()) {
            return $birth;
        }

        if (!$useBaptismAsBirthFallback) {
            return $birth instanceof Fact ? $birth : null;
        }

        $tags = $baptismFallbackPriority === 'BAPM' ? ['BAPM', 'CHR'] : ['CHR', 'BAPM'];
        foreach ($tags as $tag) {
            foreach ($individual->facts([$tag]) as $candidate) {
                if ($candidate instanceof Fact && $candidate->date()->isOK()) {
                    return $candidate;
                }
            }
        }

        return $birth instanceof Fact ? $birth : null;
    }

    /**
     * Return a person's latest fact of the requested type.
     * Undated facts are retained as a fallback when no dated fact exists.
     */
    public static function latestFactSummary(Individual $individual, string $tag, PlaceDisplayConfig $placeDisplay, bool $withoutLabel = false): string
    {
        $facts = array_values($individual->facts([$tag])->all());
        if ($facts === []) {
            return '';
        }

        usort($facts, static function (Fact $left, Fact $right): int {
            $leftDate = $left->date();
            $rightDate = $right->date();
            $leftDay = $leftDate->isOK() ? $leftDate->julianDay() : PHP_INT_MIN;
            $rightDay = $rightDate->isOK() ? $rightDate->julianDay() : PHP_INT_MIN;

            return $rightDay <=> $leftDay;
        });

        return $withoutLabel
            ? self::eventDetailsSummary($facts[0], $placeDisplay)
            : self::eventSummary($facts[0], $placeDisplay);
    }

    /** @return array<int,string> */
    private static function eventPlaces(Fact $event, PlaceDisplayConfig $placeDisplay): array
    {
        $places = [];
        $plac = $event->place()->gedcomName();

        if ($placeDisplay->uses(PlaceDisplayConfig::SOURCE_PLAC) && $plac !== '') {
            $places[] = PlaceAbbreviation::getAbbreviatedPlace($plac, $placeDisplay->variant);
        }

        // In the GEDCOM-L/webtrees representation the shared-place reference
        // is normally a level-3 child of PLAC ("3 _LOC @XREF@").  Fact::attribute()
        // only reads level-2 attributes, so use the shared helper below instead
        // of silently losing the configured _LOC hierarchy in event boxes.
        $loc = self::eventLocationXref($event);
        if ($loc !== '' && (class_exists(Registry::class)) && method_exists(Registry::class, 'locationFactory')) {
            try {
                $location = Registry::locationFactory()->make($loc, $event->record()->tree());
                if ($location !== null) {
                    if ($placeDisplay->uses(PlaceDisplayConfig::SOURCE_LOC_HISTORICAL) && class_exists('Vesta\\Model\\GedcomDateInterval') && method_exists($location, 'primaryPlaceAt')) {
                        $dateClass = 'Vesta\\Model\\GedcomDateInterval';
                        $date = $dateClass::create($event->attribute('DATE'));
                        $place = $location->primaryPlaceAt($date);
                        // Shared-place hierarchies may contain more levels than a
                        // PLAC value. Keep them complete; the abbreviation option
                        // is intentionally limited to the GEDCOM PLAC value.
                        $places[] = $place->gedcomName();
                    }
                    if ($placeDisplay->uses(PlaceDisplayConfig::SOURCE_LOC_CURRENT) && method_exists($location, 'primaryPlace')) {
                        $place = $location->primaryPlace();
                        $places[] = $place->gedcomName();
                    }
                }
            } catch (\Throwable) {
                // Optional Vesta location support must never break the tab.
            }
        }

        return array_values(array_unique(array_filter($places, static fn (string $place): bool => trim($place) !== '')));
    }

    /**
     * Find the shared-place XREF attached to a fact's PLAC structure.
     *
     * webtrees also accepts a legacy level-2 _LOC attribute in some records,
     * therefore both forms are supported here.
     */
    private static function eventLocationXref(Fact $event): string
    {
        $direct = trim((string) $event->attribute('_LOC'), "@ ");
        if ($direct !== '') {
            return $direct;
        }

        if (preg_match('/\n2 PLAC\b[^\n]*(?:\n3 (?!_LOC\b)[^\n]*)*\n3 _LOC\s+@([^@]+)@/', $event->gedcom(), $match) === 1) {
            return trim($match[1]);
        }

        return '';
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
        $childGedcom = self::visibleGedcom($child);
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
        $childGedcom = self::visibleGedcom($child);
        if (preg_match('/\n2 AGE STILLBORN/i', $childGedcom, $match)) {
            return I18N::translate('Stillborn');
        }        
        if (preg_match('/\n2 AGE INFANT/i', $childGedcom, $match)) {
            return I18N::translate('Died as infant');
        }
        return '';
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
                if ($family1->xref() === $family2->xref() && self::isBiologicalChildInFamily($individual1, $family1) && self::isBiologicalChildInFamily($individual2, $family2)) {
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

   /**
    * translate family part names
    *
    * @param string $type (in lower case and using _)
    * @return string
    */
    public static function translateFamilyPart(string $type): string
    {
        return match ($type) {
            'great_grandparents'      => I18N::translate('Great-grandparents'),
            'grandparents'            => I18N::translate('Grandparents'),
            'grandaunts_uncles'      => I18N::translate('Grandaunts and Granduncles'),
            'uncles_and_aunts'        => I18N::translate('Uncles and Aunts'),
            'uncles_and_aunts_bm'     => I18N::translate('Uncles and Aunts by marriage'),
            'parents'                 => I18N::translate('Parents'),
            'ex_partners_of_parents' => I18N::translate('Ex-partners of parents'),
            'parents_in_law'          => I18N::translate('Parents-in-law'),
            'co_parents_in_law'       => I18N::translate('Co-parents-in-law'),
            'partners'                => I18N::translate('Partners'),
            'partner_chains'          => I18N::translate('Partner network'),
            'godparents_witnesses'    => I18N::translate('Godparents and witnesses'),
            'siblings'                => I18N::translate('Siblings'),
            'siblings_in_law'         => I18N::translate('Siblings-in-law'),
            'co_siblings_in_law'      => I18N::translate('Co-siblings-in-law'),
            'cousins'                 => I18N::translate('Cousins'),
            'nephews_and_nieces'      => I18N::translate('Nephews and Nieces'),
            'grandnephews_nieces'     => I18N::translate('Grandnephews and Grandnieces'),
            'children'                => I18N::translate('Children'),
            'children_in_law'         => I18N::translate('Children-in-law'),
            'grandchildren'           => I18N::translate('Grandchildren'),
            'great_grandchildren'     => I18N::translate('Great-grandchildren'),
            'grandchildren_in_law'    => I18N::translate('Grandchildren-in-law'),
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
            'great_grandparents'      => I18N::translateContext('Family part name in sentence', 'great-grandparents'),
            'grandparents'            => I18N::translateContext('Family part name in sentence', 'grandparents'),
            'grandaunts_uncles'      => I18N::translateContext('Family part name in sentence', 'grandaunts and granduncles'),
            'uncles_and_aunts'        => I18N::translateContext('Family part name in sentence', 'uncles and aunts'),
            'uncles_and_aunts_bm'     => I18N::translateContext('Family part name in sentence', 'uncles and aunts by marriage'),
            'parents'                 => I18N::translateContext('Family part name in sentence', 'parents'),
            'ex_partners_of_parents' => I18N::translateContext('Family part name in sentence', 'ex-partners of parents'),
            'parents_in_law'          => I18N::translateContext('Family part name in sentence', 'parents-in-law'),
            'co_parents_in_law'       => I18N::translateContext('Family part name in sentence', 'co-parents-in-law'),
            'partners'                => I18N::translateContext('Family part name in sentence', 'partners'),
            'partner_chains'          => I18N::translateContext('Family part name in sentence', 'partner networks'),
            'godparents_witnesses'    => I18N::translateContext('Family part name in sentence', 'godparents and witnesses'),
            'siblings'                => I18N::translateContext('Family part name in sentence', 'siblings'),
            'siblings_in_law'         => I18N::translateContext('Family part name in sentence', 'siblings-in-law'),
            'co_siblings_in_law'      => I18N::translateContext('Family part name in sentence', 'co-siblings-in-law'),
            'cousins'                 => I18N::translateContext('Family part name in sentence', 'cousins'),
            'nephews_and_nieces'      => I18N::translateContext('Family part name in sentence', 'nephews and nieces'),
            'grandnephews_nieces'     => I18N::translateContext('Family part name in sentence', 'grandnephews and grandnieces'),
            'children'                => I18N::translateContext('Family part name in sentence', 'children'),
            'children_in_law'         => I18N::translateContext('Family part name in sentence', 'children-in-law'),
            'grandchildren'           => I18N::translateContext('Family part name in sentence', 'grandchildren'),
            'great_grandchildren'     => I18N::translateContext('Family part name in sentence', 'great-grandchildren'),
            'grandchildren_in_law'    => I18N::translateContext('Family part name in sentence', 'grandchildren-in-law'),
            'great_grandchild_in_law' => I18N::translateContext('Family part name in sentence', 'great-grandchildren-in-law'),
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
            Great_grandparents::GROUP_GREATGRANDPARENTS_BIO                   => I18N::translate('Biological great-grandparents'),
            Grandparents::GROUP_GRANDPARENTS_BIO                              => I18N::translate('Biological grandparents'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_FULL_BIO                  => I18N::translate('Biological full siblings of biological grandparents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_FULL_BIO                        => I18N::translate('Biological full siblings of biological parents'),
            Parents::GROUP_PARENTS_BIO                                        => I18N::translate('Biological parents'),
            Siblings::GROUP_SIBLINGS_FULL                                     => I18N::translate('Biological full siblings'),
            Cousins::GROUP_COUSINS_FULL_BIO                                   => I18N::translate('Biological children of biological full siblings of biological parents'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_FULLSIBLING         => I18N::translate('Biological children of biological full siblings'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_FULL          => I18N::translate('Biological grandchildren of biological full siblings'),
            Children::GROUP_CHILDREN_BIO                                      => I18N::translate('Biological children'),
            Grandchildren::GROUP_GRANDCHILDREN_BIO                            => I18N::translate('Biological grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIOLOGICAL          => I18N::translate('Biological great-grandchildren'),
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
        return match ($groupName) {
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_BIO         => I18N::translate('Biological grandparents of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_BIO         => I18N::translate('Biological grandparents of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_BIO              => I18N::translate('Biological grandparents of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_STEPBIO     => I18N::translate('Stepparents of biological parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_STEPBIO     => I18N::translate('Stepparents of biological parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_STEPBIO          => I18N::translate('Stepparents of biological grandparent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_BIOSOCIAL   => I18N::translate('Social parents of biological parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_BIOSOCIAL   => I18N::translate('Social parents of biological parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_BIOSOCIAL        => I18N::translate('Social parents of biological grandparent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_STEP        => I18N::translate('Parents of stepparent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_STEP        => I18N::translate('Parents of stepparent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_STEP             => I18N::translate('Parents of stepparent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_STEP_STEP   => I18N::translate('Stepparents of stepparent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_STEP_STEP   => I18N::translate('Stepparents of stepparent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_STEP_STEP        => I18N::translate('Stepparents of stepparent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_SOCIAL      => I18N::translate('Parents of social parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_SOCIAL      => I18N::translate('Parents of social parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_SOCIAL           => I18N::translate('Parents of social parent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_SOCIAL_STEP => I18N::translate('Stepparents of social parent of father'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_SOCIAL_STEP => I18N::translate('Stepparents of social parent of mother'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_SOCIAL_STEP      => I18N::translate('Stepparents of social parent of parent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_STEP_PARENTS           => I18N::translate('Grandparents of stepparent'),
            Great_grandparents::GROUP_GREATGRANDPARENTS_SOCIAL_PARENTS         => I18N::translate('Grandparents of social parent'),
            Grandparents::GROUP_GRANDPARENTS_FATHER_BIO         => I18N::translate('Biological parents of father'),
            Grandparents::GROUP_GRANDPARENTS_MOTHER_BIO         => I18N::translate('Biological parents of mother'),
            Grandparents::GROUP_GRANDPARENTS_U_BIO              => I18N::translate('Biological parents of parent'),
            Grandparents::GROUP_GRANDPARENTS_FATHER_STEP        => I18N::translate('Stepparents of father'),
            Grandparents::GROUP_GRANDPARENTS_MOTHER_STEP        => I18N::translate('Stepparents of mother'),
            Grandparents::GROUP_GRANDPARENTS_U_STEP             => I18N::translate('Stepparents of parent'),
            Grandparents::GROUP_GRANDPARENTS_STEP_PARENTS       => I18N::translate('Parents of stepparent'),
            Grandparents::GROUP_GRANDPARENTS_FATHER_SOCIAL      => I18N::translate('Social parents of father'),
            Grandparents::GROUP_GRANDPARENTS_MOTHER_SOCIAL      => I18N::translate('Social parents of mother'),
            Grandparents::GROUP_GRANDPARENTS_U_SOCIAL           => I18N::translate('Social parents of parent'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_FATHER      => I18N::translate('Parents of social father'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_MOTHER      => I18N::translate('Parents of social mother'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_PARENT      => I18N::translate('Parents of social parent'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_FATHER_STEP => I18N::translate('Stepparents of social father'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_MOTHER_STEP => I18N::translate('Stepparents of social mother'),
            Grandparents::GROUP_GRANDPARENTS_SOCIAL_PARENT_STEP => I18N::translate('Stepparents of social parent'),
            Grandparents::GROUP_GRANDPARENTS_STEP_PARENT_STEP   => I18N::translate('Stepparents of stepparent'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_BIO_GRANDPARENT    => I18N::translate('Siblings and half siblings of biological grandparents'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_SOCIAL_GRANDPARENT => I18N::translate('Siblings and half siblings of social grandparents'),
            Grandaunts_uncles::GROUP_GRANDAUNTUNCLE_STEP_GRANDPARENT   => I18N::translate('Siblings and half siblings of stepgrandparents'),
            Parents::GROUP_PARENTS_BIO                          => I18N::translate('Biological parents'),
            Parents::GROUP_PARENTS_SOCIAL                       => I18N::translate('Social parents'),
            Parents::GROUP_PARENTS_SEALING                      => I18N::translate('Sealing parents'),
            Parents::GROUP_PARENTS_STEP                         => I18N::translate('Stepparents'),
            Ex_partners_of_parents::GROUP_EX_PARTNERS_BIOLOGICAL => I18N::translate('Ex-partners of biological parents'),
            Ex_partners_of_parents::GROUP_EX_PARTNERS_STEP       => I18N::translate('Ex-partners of stepparents'),
            Ex_partners_of_parents::GROUP_EX_PARTNERS_SOCIAL     => I18N::translate('Ex-partners of social parents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_BIO_PARENT        => I18N::translate('Siblings and half siblings of biological parents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_SOCIAL_PARENT     => I18N::translate('Siblings and half siblings of social parents'),
            Uncles_and_aunts::GROUP_UNCLEAUNT_STEP_PARENT       => I18N::translate('Siblings and half siblings of stepparents'),
            Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_BIO_PARENT    => I18N::translate('Partners of siblings and half siblings of biological parents'),
            Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_SOCIAL_PARENT => I18N::translate('Partners of siblings and half siblings of social parents'),
            Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_STEP_PARENT   => I18N::translate('Partners of siblings and half siblings of stepparents'),
            Cousins::GROUP_COUSINS_FULL_FATHER                  => I18N::translate('Children of full siblings of father'),
            Cousins::GROUP_COUSINS_FULL_MOTHER                  => I18N::translate('Children of full siblings of mother'),
            Cousins::GROUP_COUSINS_FULL_U                       => I18N::translate('Children of full siblings of parent'),
            Cousins::GROUP_COUSINS_HALF_FATHER                  => I18N::translate('Children of half siblings of father'),
            Cousins::GROUP_COUSINS_HALF_MOTHER                  => I18N::translate('Children of half siblings of mother'),
            Cousins::GROUP_COUSINS_HALF_U                       => I18N::translate('Children of half siblings of parent'),
            Cousins::GROUP_COUSINS_FULL_SOCIAL                  => I18N::translate('Children of full siblings of social parents'),
            Cousins::GROUP_COUSINS_HALF_SOCIAL                  => I18N::translate('Children of half siblings of social parents'),
            Cousins::GROUP_COUSINS_FULL_STEP                    => I18N::translate('Children of full siblings of stepparents'),
            Cousins::GROUP_COUSINS_HALF_STEP                    => I18N::translate('Children of half siblings of stepparents'),
            Siblings::GROUP_SIBLINGS_FULL                       => I18N::translate('Full siblings'),
            Siblings::GROUP_SIBLINGS_HALF                       => I18N::translate('Half siblings'),
            Siblings::GROUP_SIBLINGS_SOCIAL                     => I18N::translate('Social siblings'),
            Siblings::GROUP_SIBLINGS_STEP                       => I18N::translate('Stepsiblings'),
            Siblings_in_law::GROUP_SIBLINGSINLAW_SIBOFP         => I18N::translate('Siblings of partners'),
            Siblings_in_law::GROUP_SIBLINGSINLAW_POFSIB         => I18N::translate('Partners of siblings'),
            Co_siblings_in_law::GROUP_COSIBLINGSINLAW_SIBPARSIB => I18N::translate('Siblings of siblings-in-law'),
            Co_siblings_in_law::GROUP_COSIBLINGSINLAW_PARSIBPAR => I18N::translate('Partners of siblings-in-law'),
            Children::GROUP_CHILDREN_BIO                         => I18N::translate('Biological children'),
            Children::GROUP_CHILDREN_SOCIAL                     => I18N::translate('Social children'),
            Children::GROUP_CHILDREN_SEALING                    => I18N::translate('Children linked by sealing'),
            Children::GROUP_CHILDREN_STEP                       => I18N::translate('Stepchildren'),
            Children_in_law::GROUP_CHILDRENINLAW_BIO            => I18N::translate('Partners of biological children'),
            Children_in_law::GROUP_CHILDRENINLAW_SOCIAL         => I18N::translate('Partners of social children'),
            Children_in_law::GROUP_CHILDRENINLAW_STEP           => I18N::translate('Partners of stepchildren'),
            Co_parents_in_law::GROUP_COPARENTSINLAW_BIO         => I18N::translate('Parents-in-law of biological children'),
            Co_parents_in_law::GROUP_COPARENTSINLAW_STEP        => I18N::translate('Parents-in-law of stepchildren'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING => I18N::translate('Children of siblings'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_PARTNER_SIBLING => I18N::translate('Siblings\' stepchildren'),
            Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING_PARTNER => I18N::translate('Children of siblings of partners'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD => I18N::translate('Children of nephews and nieces'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD => I18N::translate('Social children of nephews and nieces'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_STEPCHILD => I18N::translate('Stepchildren of nephews and nieces'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_SIBLING => I18N::translate('Children of nephews and nieces from the sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD_SIBLING => I18N::translate('Social children of nephews and nieces from the sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_STEP_SIBLING => I18N::translate('Children of nephews and nieces from the step-sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD_STEP_SIBLING => I18N::translate('Social children of nephews and nieces from the step-sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_SIBLING_PARTNER => I18N::translate('Children of nephews and nieces from the partners\' sibling line'),
            Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_SOCIAL_CHILD_SIBLING_PARTNER => I18N::translate('Social children of nephews and nieces from the partners\' sibling line'),
            Godparents_witnesses::GROUP_LINKED_PERSONS          => I18N::translate('Godparents, witnesses, and other linked persons'),
            Grandchildren::GROUP_GRANDCHILDREN_BIO               => I18N::translate('Biological grandchildren'),
            Grandchildren::GROUP_GRANDCHILDREN_CHILD_SOCIAL      => I18N::translate('Children of social children'),
            Grandchildren::GROUP_GRANDCHILDREN_SOCIAL_CHILD      => I18N::translate('Social children of children'),
            Grandchildren::GROUP_GRANDCHILDREN_STEP_CHILD        => I18N::translate('Stepchildren of children'),
            Grandchildren::GROUP_GRANDCHILDREN_CHILD_STEP        => I18N::translate('Children of stepchildren'),
            Grandchildren::GROUP_GRANDCHILDREN_STEP_STEP         => I18N::translate('Stepchildren of stepchildren'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_BIO   => I18N::translate('Partners of biological grandchildren'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_SOCIAL_CHILD => I18N::translate('Partners of social children of children'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_STEP_CHILD => I18N::translate('Partners of stepchildren of children'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_CHILD_STEP => I18N::translate('Partners of children of stepchildren'),
            Grandchildren_in_law::GROUP_GRANDCHILDRENINLAW_STEP_STEP => I18N::translate('Partners of stepchildren of stepchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIOLOGICAL => I18N::translate('Biological great-grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIO    => I18N::translate('Children of biological grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_SOCIAL_CHILD => I18N::translate('Social children of grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_CHILD_SOCIAL => I18N::translate('Children of social grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_CHILD_STEP => I18N::translate('Children of stepgrandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_STEP => I18N::translate('Stepchildren of grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_STEP_SOCIAL => I18N::translate('Stepchildren of social grandchildren'),
            Great_grandchildren::GROUP_GREATGRANDCHILDREN_STEP_STEP => I18N::translate('Stepchildren of stepgrandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_BIO => I18N::translate('Partners of biological great-grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_SOCIAL_CHILD => I18N::translate('Partners of social children of grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_CHILD_SOCIAL => I18N::translate('Partners of children of social grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_CHILD_STEP => I18N::translate('Partners of children of stepgrandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_STEP => I18N::translate('Partners of stepchildren of grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_STEP_SOCIAL => I18N::translate('Partners of stepchildren of social grandchildren'),
            Great_grandchild_in_law::GROUP_GREATGRANDCHILDRENINLAW_STEP_STEP => I18N::translate('Partners of stepchildren of stepgrandchildren'),
            default                                             => $groupName,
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
    public static function translateKnownDateRange(string $startDate, ?string $startDateType, ?string $endDate, ?string $endDateType): string
    {
        return match ($startDateType . '-' . $endDateType) {
            'year-today' => I18N::translateContext('Date range: year to today', 'The known dates range from %1$s to today.', $startDate),
            'date-today' => I18N::translateContext('Date range: date to today', 'The known dates range from %1$s to today.', $startDate),
            'year-year'  => I18N::translateContext('Date range: year to year', 'The known dates range from %1$s to %2$s.', $startDate, $endDate),
            'year-date'  => I18N::translateContext('Date range: year to date', 'The known dates range from %1$s to %2$s.', $startDate, $endDate),
            'date-year'  => I18N::translateContext('Date range: date to year', 'The known dates range from %1$s to %2$s.', $startDate, $endDate),
            'date-date'  => I18N::translateContext('Date range: date to date', 'The known dates range from %1$s to %2$s.', $startDate, $endDate),
            default      => I18N::translateContext('Date range: date to date', 'The known dates range from %1$s to %2$s.', $startDate, $endDate ?? MoreI18N::xlate('today')),
        };
    }
}
