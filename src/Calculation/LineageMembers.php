<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use function in_array;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Children;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandchildren;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandchildren;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Great_grandparents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Parents;

/** Select generation members and their biological subsets. */
final class LineageMembers
{
    /**
     * @param object $familyPart
     * @return array<int,Individual>
     */
    public function collectIndividualsFromFamilyPart(object $familyPart): array
    {
        $individuals = [];

        if (!isset($familyPart->groups) || !is_iterable($familyPart->groups)) {
            return [];
        }

        foreach ($familyPart->groups as $group) {
            if (!isset($group->entries) || !is_iterable($group->entries)) {
                continue;
            }

            foreach ($group->entries as $entry) {
                $individual = $entry->individual ?? null;
                if ($individual instanceof Individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        return array_values($individuals);
    }

    /**
     * @param string $familyPartName
     * @param object $familyPart
     * @return array<int,Individual>
     */
    public function collectBiologicalIndividualsFromFamilyPart(string $familyPartName, object $familyPart): array
    {
        $individuals = [];

        if (!isset($familyPart->groups) || !is_iterable($familyPart->groups)) {
            return [];
        }

        foreach ($familyPart->groups as $group) {
            if (!$this->isBiologicalLineageGroup($familyPartName, $group->groupName ?? '')) {
                continue;
            }

            foreach ($group->entries ?? [] as $entry) {
                $individual = $entry->individual ?? null;
                if ($individual instanceof Individual) {
                    $individuals[$individual->xref()] = $individual;
                }
            }
        }

        return array_values($individuals);
    }

    /**
     * @param string $familyPartName
     * @param string $groupName
     * @return bool
     */
    private function isBiologicalLineageGroup(string $familyPartName, string $groupName): bool
    {
        return match ($familyPartName) {
            'parents' => $groupName === Parents::GROUP_PARENTS_BIO,
            'grandparents' => in_array($groupName, [
                Grandparents::GROUP_GRANDPARENTS_FATHER_BIO,
                Grandparents::GROUP_GRANDPARENTS_MOTHER_BIO,
                Grandparents::GROUP_GRANDPARENTS_U_BIO,
            ], true),
            'great_grandparents' => in_array($groupName, [
                Great_grandparents::GROUP_GREATGRANDPARENTS_FATHERSIDE_BIO,
                Great_grandparents::GROUP_GREATGRANDPARENTS_MOTHERSIDE_BIO,
                Great_grandparents::GROUP_GREATGRANDPARENTS_USIDE_BIO,
            ], true),
            'children' => $groupName === Children::GROUP_CHILDREN_BIO,
            'grandchildren' => $groupName === Grandchildren::GROUP_GRANDCHILDREN_BIO,
            'great_grandchildren' => $groupName === Great_grandchildren::GROUP_GREATGRANDCHILDREN_BIO,
            default => false,
        };
    }
}
