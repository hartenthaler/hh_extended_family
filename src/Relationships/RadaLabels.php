<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\MoreI18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

/** Contextual milk-kinship labels, never a global property of a person. */
final class RadaLabels
{
    /** @return list<string> */
    public static function parentLabels(Individual $child, Individual $parent, Family $family): array
    {
        if (!self::visibleAssignment($child, $family) || !$parent->canShow()
            || ChildFamilyLinks::pedigreeType($child, $family) !== PedigreeLinkageType::VALUE_RADA) {
            return [];
        }
        foreach ($family->facts(['HUSB', 'WIFE']) as $link) {
            if ($link->canShow() && $link->value() === '@' . $parent->xref() . '@') {
                return substr($link->tag(), -4) === 'WIFE'
                    && ParentChildRelation::type($parent, $child, $family) === PedigreeLinkageType::VALUE_RADA
                    ? [self::rada(), I18N::translate('Wet nurse')]
                    : [self::rada()];
            }
        }
        return [];
    }

    /** @return list<string> */
    public static function siblingLabels(Individual $proband, Individual $sibling, Family $family): array
    {
        if (!self::visibleAssignment($proband, $family) || !self::visibleAssignment($sibling, $family)) {
            return [];
        }
        $types = [ChildFamilyLinks::pedigreeType($proband, $family),
            ChildFamilyLinks::pedigreeType($sibling, $family)];
        if (!in_array(PedigreeLinkageType::VALUE_RADA, $types, true)
            || array_diff($types, [PedigreeLinkageType::VALUE_BIRTH, PedigreeLinkageType::VALUE_RADA]) !== []) {
            return [];
        }
        $mother = self::mother($family);
        $maternalTypes = $mother === null ? [] : [ParentChildRelation::type($mother, $proband, $family),
            ParentChildRelation::type($mother, $sibling, $family)];
        if ($maternalTypes === [] || !in_array(PedigreeLinkageType::VALUE_RADA, $maternalTypes, true)
            || array_diff($maternalTypes, [PedigreeLinkageType::VALUE_BIRTH, PedigreeLinkageType::VALUE_RADA]) !== []) {
            return [self::rada()];
        }
        return [self::rada(), match (WebtreesCompatibility::sexValue($sibling)) {
            'M' => I18N::translate('Milk brother'),
            'F' => I18N::translate('Milk sister'),
            default => I18N::translate('Milk sibling'),
        }];
    }

    private static function visibleAssignment(Individual $child, Family $family): bool
    {
        return $child->canShow() && $family->canShow() && ChildFamilyLinks::facts($child, $family) !== [];
    }

    private static function mother(Family $family): ?Individual
    {
        $mothers = [];
        foreach ($family->facts(['WIFE']) as $link) {
            $mother = $link->canShow() ? $link->target() : null;
            if ($mother instanceof Individual && $mother->canShow()) {
                $mothers[$mother->xref()] = $mother;
            }
        }
        return count($mothers) === 1 ? reset($mothers) : null;
    }

    private static function rada(): string
    {
        // Core-owned vocabulary: do not add Rada to the module's translation catalog.
        return MoreI18N::xlateContext('Pedigree', 'Rada');
    }
}
