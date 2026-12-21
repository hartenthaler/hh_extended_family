<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

/** Request-local evidence only; never choose among different eligible parents in one role. */
final class BiologicalParentResolver
{
    /** @return array{father:?Individual,mother:?Individual,ambiguous:bool,notes:list<string>} */
    public function resolve(Individual $child): array
    {
        $result = ['father' => null, 'mother' => null, 'ambiguous' => false, 'notes' => []];
        if (!$this->available($child)) {
            return $result;
        }
        foreach ($child->facts(['FAMC', 'ADOP'], false, WebtreesCompatibility::hiddenAccessLevel()) as $fact) {
            if (!$fact->isPendingAddition() && !$fact->canShow()) {
                return $result;
            }
        }
        $candidates = ['HUSB' => [], 'WIFE' => []];
        $families = [];
        foreach ($child->facts(['FAMC']) as $link) {
            if ($link->isPendingAddition()) {
                continue;
            }
            $family = $link->target();
            if (!$family instanceof Family || !$family->canShow() || $family->isPendingAddition()
                || $family->tree()->id() !== $child->tree()->id() || isset($families[$family->xref()])) {
                continue;
            }
            $families[$family->xref()] = true;
            $this->readFamily($child, $family, $candidates, $result);
        }
        foreach (['HUSB' => 'father', 'WIFE' => 'mother'] as $role => $key) {
            $result[$key] = count($candidates[$role]) === 1 ? reset($candidates[$role]) : null;
            $result['ambiguous'] = $result['ambiguous'] || count($candidates[$role]) > 1;
        }
        if ($result['father'] !== null && $result['mother'] !== null
            && $result['father']->xref() === $result['mother']->xref()) {
            $result['father'] = $result['mother'] = null;
            $result['ambiguous'] = true;
        }
        $result['notes'] = array_values(array_unique($result['notes']));
        return $result;
    }

    private function available(Individual $person): bool
    {
        return !$person->isPendingAddition() && $person->canShow()
            && ExtendedFamilySupport::canShowIndividualName($person);
    }

    private function readFamily(Individual $child, Family $family, array &$candidates, array &$result): void
    {
        foreach (ChildFamilyLinks::facts($child, $family) as $link) {
            $status = strtolower(trim($link->attribute('STAT')));
            if (!$link->isPendingAddition() && in_array($status, ['challenged', 'disproven'], true)) {
                $result['notes'][] = $status;
            }
        }
        $types = ['HUSB' => [], 'WIFE' => []];
        foreach ($family->facts(['CHIL']) as $link) {
            if ($link->isPendingAddition() || trim($link->value(), '@') !== $child->xref()) {
                continue;
            }
            $resolver = new ChildParentage($child, $family, $link);
            foreach ($resolver->resolveRoles() as $role => $type) {
                $types[$role][] = $type;
            }
            $result['ambiguous'] = $result['ambiguous'] || $resolver->conflicting;
        }
        foreach ($family->facts(['HUSB', 'WIFE']) as $link) {
            $role = substr($link->tag(), -4);
            $values = array_unique($types[$role]);
            if ($link->isPendingAddition() || $values !== ['birth']) {
                $result['ambiguous'] = $result['ambiguous'] || count($values) > 1;
                continue;
            }
            $parent = $link->target();
            if ($parent instanceof Individual && $parent->tree()->id() === $child->tree()->id()
                && $this->available($parent)) {
                $candidates[$role][$parent->xref()] = $parent;
            }
        }
    }
}
