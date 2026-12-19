<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

/** Determine which shared-child assignments may be described publicly. */
final class SharedChildrenResolver
{
    /** @return array{list<string>,bool} */
    public function resolve(Family $family): array
    {
        $types = [];
        $hasChildren = false;
        $parentsVisible = $this->hasTwoVisibleParents($family);
        foreach ($family->facts(['CHIL']) as $link) {
            $child = Registry::individualFactory()->make(trim($link->value(), '@'), $family->tree());
            if ($child === null || !$child->canShow()
                || in_array(ChildFamilyLinks::pedigreeType($child, $family),
                    [null, PedigreeLinkageType::VALUE_SEALING], true)) {
                continue;
            }
            $hasChildren = true;
            if ($parentsVisible && $this->parentageFactsVisible($child)) {
                $types[] = (new ChildParentage($child, $family, $link))->resolve();
            }
        }
        $order = ['birth', 'adopted', 'foster', 'rada', 'unspecified'];
        return [array_values(array_intersect($order, array_unique($types))), $hasChildren];
    }

    private function hasTwoVisibleParents(Family $family): bool
    {
        $links = $family->facts(['HUSB', 'WIFE']);
        $parents = [];
        foreach ($links as $link) {
            $parent = Registry::individualFactory()->make(trim($link->value(), '@'), $family->tree());
            if ($parent !== null && $parent->canShow()) {
                $parents[$parent->xref()] = true;
            }
        }
        return count($links) === 2 && count($parents) === 2;
    }

    /** Inspect permissions, never protected linkage/adoption contents. */
    private function parentageFactsVisible(Individual $child): bool
    {
        $facts = $child->facts(['FAMC', 'ADOP'], false, WebtreesCompatibility::hiddenAccessLevel());
        foreach ($facts as $fact) {
            if (!$fact->canShow()) {
                return false;
            }
        }
        return true;
    }
}
