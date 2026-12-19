<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Fact;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;

/** Use only visible statements when interpreting a child-family assignment. */
final class ChildFamilyLinks
{
    /** @return list<Fact> */
    public static function facts(Individual $child, Family $family): array
    {
        if ($child->tree()->id() !== $family->tree()->id()) {
            return [];
        }
        $facts = [];
        foreach ($child->facts(['FAMC']) as $fact) {
            if ($fact->canShow() && $fact->value() === '@' . $family->xref() . '@') {
                $facts[] = $fact;
            }
        }
        return $facts;
    }

    public static function isDisproven(Individual $child, Family $family): bool
    {
        foreach (self::facts($child, $family) as $fact) {
            if (strtoupper(trim($fact->attribute('STAT'))) === 'DISPROVEN') {
                return true;
            }
        }
        return false;
    }

    /** Null excludes a disproven link; absent visible PEDI retains the birth convention. */
    public static function pedigreeType(Individual $child, Family $family): ?string
    {
        $facts = self::facts($child, $family);
        foreach ($facts as $fact) {
            if (strtoupper(trim($fact->attribute('STAT'))) === 'DISPROVEN') {
                return null;
            }
        }
        return strtoupper(trim(($facts[0] ?? null)?->attribute('PEDI') ?? ''))
            ?: PedigreeLinkageType::VALUE_BIRTH;
    }

    /** Keep ordinary core visibility, including its private-relationship preference.
     *  Sealing-only links are listed explicitly in the direct children part,
     *  but do not supply genealogical paths to the other family parts.
     *  @return iterable<Individual>
     */
    public static function children(Family $family, bool $includeSealing = false): iterable
    {
        foreach ($family->children() as $child) {
            $type = self::pedigreeType($child, $family);
            if ($type !== null && ($includeSealing || $type !== PedigreeLinkageType::VALUE_SEALING)) {
                yield $child;
            }
        }
    }
}
