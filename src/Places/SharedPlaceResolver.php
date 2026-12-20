<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Elements\LanguageId;
use Fisharebest\Webtrees\Factories\LocationFactory;
use Fisharebest\Webtrees\Registry;

use Hartenthaler\Webtrees\Module\ExtendedFamily\Places\VisibilityPolicy;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Places\RequestCache;
use LengthException;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Reads GEDCOM-L directly; no Shared Places module or external lookup required. */
final class SharedPlaceResolver
{
    private RequestCache|null $coreCache = null;
    /** @var array<string,array{name:list<Fact>,parents:list<Fact>,gov:list<Fact>}|null> */
    private array $locations = [];
    private string|null $context = null;
    private int $visits = 0;
    /** @var array<int|string,string>|null */
    private array|null $languageNames = null;

    public function __construct(private readonly VisibilityPolicy $visibility)
    {
    }

    private function prepareContext(): void
    {
        // Request-local only. Also prevent stale permissions if a caller changes roles mid-request.
        $context = json_encode([Auth::id(), Auth::accessLevel($this->visibility->tree),
            Auth::isEditor($this->visibility->tree), I18N::languageTag()], JSON_THROW_ON_ERROR);
        if ($context !== $this->context) {
            $this->context = $context;
            $this->coreCache = new RequestCache(Registry::cache());
            $this->locations = [];
        }
    }

    public function reference(Fact $event): string|null
    {
        $lines = explode("\n", $event->gedcom());
        $inPlace = false;
        foreach ($lines as $index => $line) {
            if (preg_match('/^2 /', $line)) {
                $inPlace = str_starts_with($line, '2 PLAC');
            }
            if (!preg_match('/^([23]) _LOC @([^@\s]+)@$/D', $line, $match)
                || ($match[1] === '3' && !$inPlace)) {
                continue;
            }
            // Preserve any explicit restrictions on the link itself.
            $level = (int) $match[1];
            $block = '1 _LOC @' . $match[2] . '@';
            foreach (array_slice($lines, $index + 1) as $child) {
                if (!preg_match('/^(\d+) (.*)$/D', $child, $sub) || (int) $sub[1] <= $level) {
                    break;
                }
                $block .= "\n" . ((int) $sub[1] - $level + 1) . ' ' . $sub[2];
            }
            $link = new Fact($block, $event->record(), sha1($block));
            return $link->canShow() ? $match[2] : null;
        }
        return null;
    }

    /** @return array{label:string,full_name:string,url:string,validity:string}|null */
    public function resolve(string $xref, string|null $date): array|null
    {
        return $this->resolveAll($xref, $date)[0] ?? null;
    }

    /** @return list<array{label:string,full_name:string,url:string,validity:string}> */
    public function resolveAll(string $xref, string|null $date): array
    {
        $period = $date === null ? PlacePeriod::today() : PlacePeriod::event($date);
        if ($period === null) {
            return [];
        }
        $this->visits = 0;
        $modern = 'Fisharebest\\Webtrees\\Http\\Controllers\\LocationPage';
        $legacy = 'Fisharebest\\Webtrees\\Http\\RequestHandlers\\LocationPage';
        $result = [];
        foreach ($this->paths($xref, $period, []) as $path) {
            if ($path['label'] !== '') {
                $result[] = ['label' => $path['label'], 'full_name' => $path['label'],
                    'validity' => PlacePeriod::label($path['period']),
                    'url' => route(class_exists($modern) ? $modern : $legacy,
                        ['tree' => $this->visibility->tree->name(), 'xref' => $xref])];
            }
        }
        return $result;
    }

    public function hasPublicName(string $xref): bool
    {
        return ($this->location($xref)['name'] ?? []) !== [];
    }

    /** @return list<Fact> */
    public function govFacts(string $xref): array
    {
        $location = $this->location($xref);
        return $location === null || $location['name'] === [] ? [] : $location['gov'];
    }

    /** @return array{name:list<Fact>,parents:list<Fact>,gov:list<Fact>}|null */
    private function location(string $xref): array|null
    {
        $this->prepareContext();
        $cache = Registry::cache();
        $factory = Registry::locationFactory();
        try {
            // Only our core LocationFactory runs in this private, reusable request cache.
            // Never import extension objects or publish core decisions into the ordinary cache.
            Registry::cache($this->coreCache ?? throw new \LogicException('Uninitialized location cache.'));
            // Fact::canShow() follows _LOC targets through Registry as well. Keep those core-only too.
            Registry::locationFactory(new LocationFactory());
            if (!array_key_exists($xref, $this->locations)) {
                $this->locations[$xref] = $this->loadLocation($xref);
            }
            return $this->locations[$xref];
        } finally {
            Registry::locationFactory($factory);
            Registry::cache($cache);
        }
    }

    /** Read once inside our isolated Core cache; retain only authorized facts.
     *  @return array{name:list<Fact>,parents:list<Fact>,gov:list<Fact>}|null
     */
    private function loadLocation(string $xref): array|null
    {
        $record = (new LocationFactory())->make($xref, $this->visibility->tree);
        if ($record === null || !$this->visibility->record($record) || $record->isPendingDeletion()) {
            return null;
        }
        return ['name' => $this->visibility->facts($record, ['NAME']),
            'parents' => array_values(array_filter($this->visibility->facts($record, ['_LOC']),
                static fn (Fact $fact): bool => in_array(strtoupper(trim($fact->attribute('TYPE'))), ['', 'POLI'], true))),
            'gov' => $this->visibility->facts($record, ['_GOV'])];
    }

    /** @param array{int,int} $period
     *  @param list<string> $seen
     *  @return list<array{label:string,period:array{int,int}}>
     */
    private function paths(string $xref, array $period, array $seen): array
    {
        if (in_array($xref, $seen, true)) {
            return [];
        }
        if (++$this->visits > 256 || count($seen) >= 32) {
            throw new LengthException();
        }
        $location = $this->location($xref);
        if ($location === null) {
            return [['label' => '', 'period' => $period]]; // Public prefix only.
        }
        $result = [];
        foreach ($this->nameSegments($location['name'], $period) as $name) {
            $label = $name['label'];
            $parents = $this->segments($location['parents'], $name['period'], false);
            if ($parents === []) {
                $result[] = ['label' => $label, 'period' => $name['period']];
            }
            foreach ($parents as $parent) {
                if ($parent['fact'] === null) {
                    $result[] = ['label' => $label, 'period' => $parent['period']];
                    continue;
                }
                if (!preg_match('/^@([^@\s]+)@$/D', $parent['fact']->value(), $match)) {
                    continue;
                }
                foreach ($this->paths($match[1], $parent['period'], [...$seen, $xref]) as $tail) {
                    $text = $label . ($tail['label'] === '' ? '' : ', ' . $tail['label']);
                    if (strlen($text) > 8192 || count($result) >= 64) {
                        throw new LengthException();
                    }
                    $result[] = ['label' => $text, 'period' => $tail['period']];
                }
            }
        }
        return $result;
    }

    /** Aliases describe one location, not separate hierarchy branches.
     *  @param list<Fact> $facts
     *  @param array{int,int} $period
     *  @return list<array{label:string,period:array{int,int}}>
     */
    private function nameSegments(array $facts, array $period): array
    {
        $groups = [];
        foreach ($this->segments($facts, $period, true) as $entry) {
            $label = trim($entry['fact']?->value() ?? '');
            if ($label === '') {
                continue;
            }
            $key = implode(':', $entry['period']);
            $groups[$key] ??= ['names' => [], 'period' => $entry['period']];
            $groups[$key]['names'][$label] = $label;
            if (count($groups[$key]['names']) > 64) {
                throw new LengthException();
            }
        }
        $result = [];
        foreach ($groups as $group) {
            // Plain GEDCOM text; the popup inserts it with textContent.
            $label = implode(' / ', $group['names']);
            if (strlen($label) > 8192) {
                throw new LengthException();
            }
            $last = array_key_last($result);
            if ($last !== null && $result[$last]['label'] === $label
                && $result[$last]['period'][1] + 1 === $group['period'][0]) {
                // Changes to an unselected language must not duplicate the selected name.
                $result[$last]['period'][1] = $group['period'][1];
            } else {
                $result[] = ['label' => $label, 'period' => $group['period']];
            }
        }
        return $result;
    }

    /** Split at changes; keep parallel alternatives instead of taking the first parent.
     *  @param list<Fact> $facts
     *  @param array{int,int} $period
     *  @return list<array{fact:Fact|null,period:array{int,int}}>
     */
    private function segments(array $facts, array $period, bool $names): array
    {
        $boundaries = [$period[0], $period[1] + 1];
        $entries = [];
        foreach ($facts as $fact) {
            $dated = $fact->attribute('DATE') !== '';
            $valid = $dated ? self::period($fact->date(), $fact->attribute('DATE')) : $period;
            if ($valid === null || $valid[1] < $period[0] || $valid[0] > $period[1]) {
                continue;
            }
            $valid = [max($valid[0], $period[0]), min($valid[1], $period[1])];
            $boundaries[] = $valid[0];
            $boundaries[] = $valid[1] + 1;
            $entries[] = ['fact' => $fact, 'period' => $valid, 'dated' => $dated];
        }
        $boundaries = array_values(array_unique($boundaries));
        sort($boundaries);
        $result = [];
        for ($i = 1; $i < count($boundaries); ++$i) {
            $part = [$boundaries[$i - 1], $boundaries[$i] - 1];
            $matches = array_filter($entries, static fn (array $e): bool =>
                $e['period'][0] <= $part[0] && $e['period'][1] >= $part[1]);
            if ($names) {
                $matches = $this->preferredNames($matches);
            } elseif (array_filter($matches, static fn (array $e): bool => $e['dated'])) {
                $matches = array_filter($matches, static fn (array $e): bool => $e['dated']);
            }
            foreach ($matches as $entry) {
                $result[] = ['fact' => $entry['fact'], 'period' => $part];
            }
            if (!$names && $matches === []) {
                $result[] = ['fact' => null, 'period' => $part];
            }
        }
        return $result;
    }

    /** @param array<int,array{fact:Fact,period:array{int,int},dated:bool}> $matches
     *  @return array<int,array{fact:Fact,period:array{int,int},dated:bool}>
     */
    private function preferredNames(array $matches): array
    {
        $localized = array_filter($matches, fn (array $e): bool => $this->languageRank($e['fact']) === 2);
        if ($localized === []) {
            $unrestricted = array_filter($matches, fn (array $e): bool =>
                !$e['dated'] && $this->languageRank($e['fact']) === 1);
            if ($unrestricted !== []) {
                return $unrestricted;
            }
            $localized = array_filter($matches, fn (array $e): bool => $this->languageRank($e['fact']) === 1);
        }
        $preferred = $localized !== [] ? $localized : $matches;
        $dated = array_filter($preferred, static fn (array $e): bool => $e['dated']);
        return $dated !== [] ? $dated : $preferred;
    }

    private function languageRank(Fact $fact): int
    {
        $language = strtolower(trim($fact->attribute('LANG')));
        $code = strtolower(explode('-', I18N::languageTag())[0]);
        $this->languageNames ??= (new LanguageId(''))->values();
        $endonym = $this->languageNames[strtoupper($language)] ?? '';
        $modern = 'Fisharebest\\Webtrees\\Factories\\LanguageFactory';
        $legacy = 'Fisharebest\\Localization\\Locale';
        $preferred = class_exists($modern)
            ? Registry::container()->get($modern)->fromLanguageTag($code)->endonym() : $legacy::create($code)->endonym();
        return $language === $code || str_starts_with($language, $code . '-')
            || ($endonym !== '' && str_contains($preferred, $endonym))
            ? 2 : ($language === '' ? 1 : 0);
    }

    /** @return array{int,int}|null */
    private static function period(Date $date, string $original): array|null
    {
        if (!$date->isOK()) {
            return null;
        }
        $min = $date->minimumJulianDay();
        $max = $date->maximumJulianDay();
        preg_match('/^(BEF|TO|AFT|FROM) /', $original, $qualifier);
        return match ($qualifier[1] ?? '') {
            'BEF' => [PHP_INT_MIN, $min - 1],
            'TO' => [PHP_INT_MIN, $max],
            'AFT' => [$max + 1, PHP_INT_MAX],
            'FROM' => !preg_match('/^FROM .+ TO /', $original) ? [$min, PHP_INT_MAX] : [$min, $max],
            default => [$min, $max],
        };
    }
}
