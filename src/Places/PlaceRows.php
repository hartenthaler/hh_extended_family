<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Fisharebest\Webtrees\I18N;

/** Display provenance stays separate from the unchanged, copyable place name. */
final class PlaceRows
{
    public static function origin(string $source, string $time): string
    {
        return match ($source . '/' . $time) {
            'gov/historical' => I18N::translate('GOV at the event date'),
            'gov/current' => I18N::translate('GOV today'),
            default => '',
        };
    }

    /** @param list<array<string,mixed>> $rows
     *  @return list<array<string,mixed>>
     */
    public static function merge(array $rows): array
    {
        $unique = [];
        foreach ($rows as $row) {
            if (($row['label'] ?? '') === '') {
                continue;
            }
            $key = json_encode([$row['label'], $row['full_name'] ?? '', $row['validity'] ?? '',
                $row['status'] ?? 'ok'], JSON_THROW_ON_ERROR);
            if (isset($unique[$key])) {
                $unique[$key]['origins'] = array_values(array_unique(array_merge(
                    (array) ($unique[$key]['origins'] ?? []), (array) ($row['origins'] ?? []))));
            } else {
                $unique[$key] = $row;
            }
        }
        return array_values($unique);
    }
}
