<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;

/** Explain why the search is incomplete, without exposing unavailable evidence. */
final class DnaSearchLimits
{
    /** @return list<string> */
    public static function descriptions(array $limits): array
    {
        $messages = [];
        foreach ($limits as $reason => $value) {
            $message = match ($reason) {
                'depth' => I18N::translate('The search covers at most %s generations of ancestors.', I18N::number($value)),
                'matches' => I18N::translate('At most %s DNA match people are considered.', I18N::number($value)),
                'match_pairs' => I18N::translate('At most %s documented DNA match pairs are considered.', I18N::number($value)),
                'candidates' => I18N::translate('At most %s records are checked for DNA matches.', I18N::number($value)),
                'parents' => I18N::translate('Parent links are examined for at most %s people.', I18N::number($value)),
                'ancestor_paths' => I18N::translate('At most %s ancestry paths are examined.', I18N::number($value)),
                'paths_per_ancestor' => I18N::translate('At most %s paths to the same ancestor are followed per test person.', I18N::number($value)),
                'queue' => I18N::translate('At most %s further ancestry paths are kept for examination.', I18N::number($value)),
                'connections' => I18N::translate('At most %s connecting paths are evaluated in total.', I18N::number($value)),
                'connections_per_match' => I18N::translate('At most %s connecting paths are evaluated per match.', I18N::number($value)),
                'cycle' => I18N::translate('An ancestry path loops back to a person already on that path and cannot be followed further.'),
                default => '',
            };
            if ($message !== '') {
                $messages[] = $message;
            }
        }
        return $messages;
    }
}
