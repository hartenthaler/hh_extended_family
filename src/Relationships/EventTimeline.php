<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

/** Queries over visible evidence; source order never establishes chronology. */
final class EventTimeline
{
    public function __construct(private readonly array $events)
    {
    }

    public function of(string ...$types): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (array $event): bool => in_array($event['type'], $types, true)
        ));
    }

    public static function before(array $first, array $second): bool
    {
        return $first['max'] !== null && $second['min'] !== null && $first['max'] < $second['min'];
    }

    public static function anyBefore(array $first, array $second): bool
    {
        foreach ($first as $left) {
            foreach ($second as $right) {
                if (self::before($left, $right)) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function afterAll(array $event, array $earlier, bool $allowUndated = false): bool
    {
        if ($earlier === []) {
            return false;
        }
        foreach ($earlier as $other) {
            if ($allowUndated && ($other['min'] === null || $event['min'] === null)) {
                continue;
            }
            if (!self::before($other, $event)) {
                return false;
            }
        }
        return true;
    }

    /** Equal evidence may be duplicated; competing dates require strict order. */
    public static function latest(array $events): ?array
    {
        $latest = null;
        foreach ($events as $candidate) {
            $others = array_filter($events, static fn (array $other): bool => $other !== $candidate);
            if ($others === [] || self::afterAll($candidate, $others)) {
                $latest = $candidate;
            }
        }
        return $latest;
    }

    public static function hasIntermediateMarriage(array $start, array $end, array $marriages): bool
    {
        foreach ($marriages as $marriage) {
            if (self::before($start, $marriage) && self::before($marriage, $end)) {
                return true;
            }
        }
        return false;
    }
}
