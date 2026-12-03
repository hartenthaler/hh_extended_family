<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Support;

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Registry;

/**
 * Small compatibility helpers for webtrees 2.2 and 2.3.
 *
 * webtrees 2.3 replaces the historic integer privacy values with the
 * AccessLevel enum. Keeping that version check here avoids scattering API
 * checks throughout the module.
 */
final class WebtreesCompatibility
{
    public static function sexValue(\Fisharebest\Webtrees\Individual $individual): string
    {
        $sex = $individual->sex();
        return $sex instanceof \BackedEnum ? (string) $sex->value : $sex;
    }

    /** Use the collection implementation provided by the installed core. */
    public static function collection(iterable $items = []):
        \Illuminate\Support\Collection|\Fisharebest\Collection\Collection
    {
        $class = class_exists('Fisharebest\\Collection\\Collection')
            ? 'Fisharebest\\Collection\\Collection' : 'Illuminate\\Support\\Collection';
        return new $class($items);
    }

    public static function collectionArray(iterable $items): array
    {
        return is_array($items) ? $items : iterator_to_array($items);
    }

    /** Match the non-strict comparison of the historic Collection::search(). */
    public static function collectionContains(iterable $items, mixed $value): bool
    {
        return in_array($value, self::collectionArray($items));
    }

    /** webtrees 2.3 renamed the HTTP 403 exception used by 2.2. */
    public static function denyAccess(): never
    {
        $exception = class_exists('Fisharebest\\Webtrees\\Http\\Exceptions\\HttpForbiddenException')
            ? 'Fisharebest\\Webtrees\\Http\\Exceptions\\HttpForbiddenException'
            : 'Fisharebest\\Webtrees\\Http\\Exceptions\\HttpAccessDeniedException';

        throw new $exception();
    }

    /**
     * The access-level value used to include hidden facts in a query.
     *
     * @return mixed int for webtrees 2.2, AccessLevel for webtrees 2.3
     */
    public static function hiddenAccessLevel(): mixed
    {
        $accessLevelClass = 'Fisharebest\\Webtrees\\Enums\\AccessLevel';

        if (class_exists($accessLevelClass)) {
            return constant($accessLevelClass . '::Hidden');
        }

        return Auth::PRIV_HIDE;
    }

    /**
     * Convert either the historic integer or the 2.3 backed enum to an int.
     */
    public static function accessLevelValue(mixed $accessLevel): int
    {
        if (is_object($accessLevel) && isset($accessLevel->value)) {
            return (int) $accessLevel->value;
        }

        return (int) $accessLevel;
    }

    /**
     * Get today's Julian day on both TimestampFactory APIs.
     */
    public static function todayJulianDay(): int
    {
        $timestampFactory = Registry::timestampFactory();

        if (method_exists($timestampFactory, 'todayJulianDay')) {
            return $timestampFactory->todayJulianDay();
        }

        return $timestampFactory->now()->julianDay();
    }
}
