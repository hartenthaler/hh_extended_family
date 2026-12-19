<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;

/** Direction-aware labels for the documented parentage on a role-loop edge. */
final class FamilyRoleLoopRelationLabel
{
    /** @param array<string,mixed> $edge */
    public static function label(array $edge, string $fromXref): string
    {
        if ($edge['type'] === 'spouse') {
            return I18N::translate('spouse of');
        }
        if ($edge['a'] === $fromXref) {
            return match ($edge['parentage'] ?? null) {
                'ADOPTED' => I18N::translate('adoptive parent of'),
                'FOSTER' => I18N::translate('foster parent of'),
                'RADA' => I18N::translate('parent by Rada of'),
                default => I18N::translate('parent of'),
            };
        }
        return match ($edge['parentage'] ?? null) {
            'ADOPTED' => I18N::translate('adopted child of'),
            'FOSTER' => I18N::translate('foster child of'),
            'RADA' => I18N::translate('child by Rada of'),
            default => I18N::translate('child of'),
        };
    }
}
