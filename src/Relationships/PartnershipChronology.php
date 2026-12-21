<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;

/** Visible evidence of when a partnership began or ended; unknown dates remain unknown. */
final class PartnershipChronology
{
    public function startDate(Family $family): ?Date
    {
        return $this->earliestFactDate($family, ['_NMR', '_STAT', 'ENGA', 'MARR']);
    }

    public function endDate(Family $family): ?Date
    {
        $date = $this->earliestFactDate($family, ['ANUL', 'DIV']);
        foreach ($family->spouses() as $spouse) {
            $date = $this->earlierDate($date, $spouse->getDeathDate());
        }

        return $date;
    }

    /** @param list<string> $tags */
    private function earliestFactDate(Family $family, array $tags): ?Date
    {
        $date = null;
        foreach ($family->facts($tags, true) as $fact) {
            if ($fact instanceof Fact) {
                $date = $this->earlierDate($date, $fact->date());
            }
        }

        return $date;
    }

    private function earlierDate(?Date $current, Date $candidate): ?Date
    {
        if ($candidate->isOK() && ($current === null || Date::compare($candidate, $current) < 0)) {
            return $candidate;
        }

        return $current;
    }
}
