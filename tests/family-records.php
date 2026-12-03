<?php

declare(strict_types=1);

// php tests/family-records.php /path/to/webtrees-with-vendor
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRecords;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

$chainFamily = new PrivacyFamily('FCALCX', "0 @FCALCX@ FAM", null, $tree);
$groupFamily = new PrivacyFamily('FCALCG', "0 @FCALCG@ FAM", null, $tree);
$groupEntry = $all->efp->parents->groups['Biological parents']->entries[0];
$fixture = (object) ['efp' => (object) [
    'summary' => (object) ['groups' => [(object) ['entries' => [(object) ['individual' => $mother]]]]],
    'parents' => (object) ['groups' => new ArrayIterator([
        (object) ['entries' => new ArrayIterator([
            (object) ['individual' => $father, 'family' => $records['FCALCP']],
            (object) ['associatedIndividual' => $calculationSibling, 'referenceFamily' => $records['FCALCC']],
            (object) ['individual' => $father],
            (object) ['individual' => $records['FCALCP'], 'family' => $mother],
            $groupEntry,
            null,
        ]), 'family' => $groupFamily],
        (object) ['entries' => 'invalid'],
        (object) [],
    ])],
    'godparents_witnesses' => (object) ['groups' => [(object) [
        'entries' => [(object) ['individual' => $mother, 'family' => $chainFamily]],
    ]]],
    'partner_chains' => (object) [
        'collectionIndividuals' => new ArrayIterator([$mother, $calculationSibling, null, $chainFamily]),
        'collectionFamilies' => new ArrayIterator([$chainFamily, null, $mother]),
    ],
    'children' => (object) ['groups' => [(object) [
        'entries' => [(object) ['individual' => $calculationChild, 'family' => $records['FCALCC']]],
    ]]],
    'siblings' => (object) ['groups' => false],
    'partners' => (object) [],
    'cousins' => null,
]];
$xrefs = static fn (iterable $items): array => array_map(
    static fn ($record): string => $record->xref(),
    WebtreesCompatibility::collectionArray($items),
);
foreach ([true, false] as $countChains) {
    $collector = new FamilyRecords($calculated->proband, $makeCalculationConfig([], $countChains));
    $people = $countChains
        ? ['ICALC0', 'ICALCF', 'ICALCS', 'ICALCM', 'ICALC2']
        : ['ICALC0', 'ICALCF', 'ICALCS', 'ICALC2'];
    $families = $countChains
        ? ['FCALCP', 'FCALCC', 'FCALCG', 'FCALCX']
        : ['FCALCP', 'FCALCC', 'FCALCG'];
    $check($xrefs($collector->collectAllIndividuals($fixture)) === $people,
        'Member selection, encounter order, unique records and chain option are preserved');
    $check($xrefs($collector->collectAllFamilies($fixture)) === $families,
        'Family fallbacks, group families, order and chain option are preserved');
    $sortedPeople = $people;
    sort($sortedPeople);
    $check(array_keys($collector->extendedFamilyMemberIndividuals($fixture)) === $sortedPeople,
        'Member index stays sorted by XREF');
    $filtered = new Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyFilterResult();
    $filtered->efp->parents = $fixture->efp->parents;
    $filtered->efp->children = $fixture->efp->children;
    $check($collector->collectGroupEntries($filtered) === [$groupEntry],
        'Rendered group entries include only GroupEntry objects');
}
$fixture->efp->partner_chains = (object) [
    'collectionIndividuals' => false, 'collectionFamilies' => 'invalid',
];
$collector = new FamilyRecords($calculated->proband, $makeCalculationConfig([]));
$check($xrefs($collector->collectAllIndividuals($fixture)) === ['ICALC0', 'ICALCF', 'ICALCS', 'ICALC2'],
    'Malformed partner-chain people are ignored');
$check($xrefs($collector->collectAllFamilies($fixture)) === ['FCALCP', 'FCALCC', 'FCALCG'],
    'Malformed partner-chain families are ignored');

echo "$checks privacy, calculation and record-collection checks passed\n";
