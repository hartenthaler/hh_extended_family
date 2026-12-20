<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;

/** Explain the actual assessment using only the viewer's permitted evidence. */
final class DnaSupportExplanation
{
    /** @return list<string> */
    public static function paragraphs(array $assessment): array
    {
        $paragraphs = [I18N::translate(
            'Matches involving this person: %1$s. Qualifying matches: %2$s. Qualifying match groups: %3$s.',
            I18N::number($assessment['matches']),
            I18N::number($assessment['qualifiedMatches']),
            I18N::number($assessment['groups'])
        )];
        $paragraphs[] = match ($assessment['level']) {
            3 => I18N::translate('Dark: a close path is included in every found path for at least one match.'),
            2 => I18N::translate('Medium: a close path is possible, but another found path bypasses this person.'),
            default => I18N::translate('Light: no match meets both the proximity and path criteria.'),
        };
        if ($assessment['ambiguousMatches'] > 0) {
            $paragraphs[] = I18N::translate('Some matches have alternative paths that bypass this person. These matches do not qualify for a higher level.');
        }
        if ($assessment['distantMatches'] > 0) {
            $paragraphs[] = I18N::translate('Some matches have paths on which this person is more than three parent-child steps from both test persons. These matches do not qualify for a higher level.');
        }
        return $paragraphs;
    }
}
