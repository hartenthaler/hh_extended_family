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

use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceAbbreviation;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceDisplayConfig;
use function array_filter;
use function array_unique;
use function class_exists;
use function e;
use function method_exists;
use function preg_match;
use function str_contains;
use function str_replace;
use function strip_tags;
use function trim;
use function usort;

/** Person-event presentation with request-local place options and optional shared-place data. */
final class PersonEvents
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
        $place = implode(' | ', $places);
        $renderedPlace = ($place === '' ? '' : '<span class="ut">' . e($place) . '</span>')
            . self::govPlaceholder($event, $placeDisplay, $places, $shortPlace);

        return self::insertPlace($summary, $shortPlace, $place, $renderedPlace);
    }

    /** Keep optional GOV loading separate from formatting the recorded event. */
    private static function govPlaceholder(
        Fact $event,
        PlaceDisplayConfig $placeDisplay,
        array $places,
        string $shortPlace
    ): string {
        $usesGov = $placeDisplay->uses(PlaceDisplayConfig::SOURCE_GOV_HISTORICAL)
            || $placeDisplay->uses(PlaceDisplayConfig::SOURCE_GOV_CURRENT);
        if (!$usesGov || $placeDisplay->module === '' || !$event->canShow() || $event->isPendingDeletion()) {
            return '';
        }
        $record = $event->record();
        $type = $record instanceof Individual ? 'individual' : ($record instanceof Family ? 'family' : '');
        if ($type === '') {
            return '';
        }
        $url = route('module', ['module' => $placeDisplay->module,
            'action' => 'GovPlace', 'tree' => $record->tree()->name(), 'xref' => $record->xref(),
            'type' => $type, 'fact' => $event->id()]);
        $prefix = $places !== [] ? ' | ' : ($shortPlace === '' ? ' — ' : '');

        return '<span class="hh-extended-family-gov-place" data-gov-url="' . e($url)
            . '" data-gov-prefix="' . e($prefix) . '" data-gov-error="'
            . e(I18N::translate('GOV hierarchy is not available.')) . '" aria-live="polite"></span>';
    }

    /** Preserve the core summary HTML while replacing or appending its place text. */
    private static function insertPlace(
        string $summary,
        string $shortPlace,
        string $place,
        string $renderedPlace
    ): string {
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
                $birthSummary = '<span class="hh-extended-family-birth-fallback" title="'
                    . e(I18N::translate('Baptismal date shown as birth date')) . '">' . $birthSummary . '</span>';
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
        $birthSpan = '<span class="hh-extended-family-birth-fallback" title="' . e($birthTitle)
            . '">' . $birthYear . '</span>';
        $deathSpan = '<span title="' . e($deathPlace . ' ' . $deathDate) . '">' . $deathYear . '</span>';

        return MoreI18N::xlate('%1$s–%2$s', $birthSpan, $deathSpan);
    }

    private static function birthFactForDisplay(
        Individual $individual,
        bool $useBaptismAsBirthFallback,
        string $baptismFallbackPriority
    ): ?Fact {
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
    public static function latestFactSummary(
        Individual $individual,
        string $tag,
        PlaceDisplayConfig $placeDisplay,
        bool $withoutLabel = false
    ): string {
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

        $places = array_merge($places, self::sharedPlaces($event, $placeDisplay));

        return array_values(array_unique(array_filter($places,
            static fn (string $place): bool => trim($place) !== '')));
    }

    /** @return list<string> Historical then current local hierarchy, without abbreviation. */
    private static function sharedPlaces(Fact $event, PlaceDisplayConfig $placeDisplay): array
    {
        // In the GEDCOM-L/webtrees representation the shared-place reference
        // is normally a level-3 child of PLAC ("3 _LOC @XREF@").  Fact::attribute()
        // only reads level-2 attributes, so use the shared helper below instead
        // of silently losing the configured _LOC hierarchy in event boxes.
        $loc = self::eventLocationXref($event);
        if ($loc === '' || !class_exists(Registry::class) || !method_exists(Registry::class, 'locationFactory')) {
            return [];
        }
        $places = [];
        try {
            $location = Registry::locationFactory()->make($loc, $event->record()->tree());
            if ($location === null) {
                return [];
            }
            if ($placeDisplay->uses(PlaceDisplayConfig::SOURCE_LOC_HISTORICAL)
                && class_exists('Vesta\\Model\\GedcomDateInterval') && method_exists($location, 'primaryPlaceAt')) {
                $dateClass = 'Vesta\\Model\\GedcomDateInterval';
                $date = $dateClass::create($event->attribute('DATE'));
                $place = $location->primaryPlaceAt($date);
                $places[] = $place->gedcomName();
            }
            if ($placeDisplay->uses(PlaceDisplayConfig::SOURCE_LOC_CURRENT)
                && method_exists($location, 'primaryPlace')) {
                $place = $location->primaryPlace();
                $places[] = $place->gedcomName();
            }
        } catch (\Throwable) {
            // Retain a historical result if the optional current hierarchy fails.
        }

        return $places;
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

        $pattern = '/\n2 PLAC\b[^\n]*(?:\n3 (?!_LOC\b)[^\n]*)*\n3 _LOC\s+@([^@]+)@/';
        if (preg_match($pattern, $event->gedcom(), $match) === 1) {
            return trim($match[1]);
        }

        return '';
    }
}
