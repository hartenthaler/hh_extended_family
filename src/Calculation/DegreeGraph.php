<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Elements\PedigreeLinkageType;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;

/** Build the relation graph including necessary connector nodes. */
final class DegreeGraph
{
    /**
     * Add spouses of the relevant families as graph-only connector nodes.
     *
     * A stepchild of a nephew/niece, for example, is connected through the
     * nephew's partner.  That partner is not necessarily a rendered person,
     * but is required to calculate the path correctly.
     *
     * @param array<string,Individual> $sourceIndividuals
     * @return array<string,Individual>
     */
    public function degreeIndividuals(array $sourceIndividuals): array
    {
        $individuals = $sourceIndividuals;

        foreach ($sourceIndividuals as $individual) {
            $families = array_merge(WebtreesCompatibility::collectionArray($individual->spouseFamilies()),
                WebtreesCompatibility::collectionArray($individual->childFamilies()));

            foreach ($families as $family) {
                foreach ($family->spouses() as $spouse) {
                    $individuals[$spouse->xref()] = $spouse;
                }
            }
        }

        ksort($individuals);

        return $individuals;
    }

    /**
     * Build the Degree graph from the source people only.  Connector nodes
     * participate in these families, but their unrelated families are not
     * traversed and therefore cannot introduce accidental shortcuts.
     *
     * @param array<string,Individual> $individuals
     * @param array<string,Individual> $sourceIndividuals
     */
    public function degreeGraph(array $individuals, array $sourceIndividuals): array
    {
        $graph = array_fill_keys(array_keys($individuals), []);
        $families = [];
        foreach ($sourceIndividuals as $individual) {
            foreach (array_merge(WebtreesCompatibility::collectionArray($individual->spouseFamilies()),
                WebtreesCompatibility::collectionArray($individual->childFamilies())) as $family) {
                $families[$family->xref()] = $family;
            }
        }
        foreach ($families as $family) {
            $spouses = array_values(array_filter(WebtreesCompatibility::collectionArray($family->spouses()), static
                fn (Individual $person): bool => isset($individuals[$person->xref()])));
            $children = array_values(array_filter(WebtreesCompatibility::collectionArray($family->children()),
                static fn (Individual $person): bool => isset($individuals[$person->xref()])
                    && !in_array(ChildFamilyLinks::pedigreeType($person, $family),
                        [null, PedigreeLinkageType::VALUE_SEALING], true)));
            $this->addDegreeClique($graph, $spouses, 'partner');
            $this->addDegreeClique($graph, $children, 'sibling'); // WikiTree: siblings are directly one Degree apart.
            foreach ($spouses as $parent) {
                foreach ($children as $child) {
                    $graph[$parent->xref()][$child->xref()] = 'child';
                    $graph[$child->xref()][$parent->xref()] = 'parent';
                }
            }
        }
        return $graph;
    }

    private function addDegreeClique(array &$graph, array $people, string $relation): void
    {
        foreach ($people as $left => $person) {
            foreach (array_slice($people, $left + 1) as $other) {
                $graph[$person->xref()][$other->xref()] = $relation;
                $graph[$other->xref()][$person->xref()] = $relation;
            }
        }
    }
}
