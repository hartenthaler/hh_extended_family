<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

/** Leave room for graph indexing, response rendering and the rest of webtrees. */
final class PedigreeMemoryBudget
{
    public static function exhausted(): bool
    {
        static $setting = null;
        static $limit = null;
        $current = ini_get('memory_limit');
        if ($setting !== $current) {
            $setting = $current;
            $value = (int) $current;
            $factor = match (strtolower(substr(trim((string) $current), -1))) {
                'k' => 1024, 'm' => 1048576, 'g' => 1073741824, default => 1,
            };
            $limit = $value > 0 ? $value * $factor : null;
        }
        return $limit !== null && $limit - memory_get_usage(true) <= 16777216;
    }
}
