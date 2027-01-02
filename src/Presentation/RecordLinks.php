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

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Http\Controllers\FamilyPage;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\PlainText;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;
use function class_exists;
use function e;
use function method_exists;
use function trim;

/** Privacy-aware record names, links and optional Vesta relationship captions. */
final class RecordLinks
{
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
            $names[] = MoreI18N::xlateContext('Unknown given name', '…') . ' '
                . MoreI18N::xlateContext('Unknown surname', '…');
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
}
