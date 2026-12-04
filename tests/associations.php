<?php

declare(strict_types=1);

// php tests/associations.php /path/to/webtrees-with-vendor
require __DIR__ . '/calculations.php';

use Fisharebest\Webtrees\Factories\GedcomRecordFactory;
use Fisharebest\Webtrees\GedcomRecord;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationEntryBuilder;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationGedcomParser;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationSeedRecords;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPartSet;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Godparents_witnesses;

Registry::gedcomRecordFactory(new class extends GedcomRecordFactory {
    public function make(string $xref, Tree $tree, ?string $gedcom = null): ?GedcomRecord
    {
        global $records;
        return $records[$xref] ?? null;
    }
});

$associationTarget = $person('IASTARGET', "1 NAME Target /Association/\n1 SEX F\n1 DEAT Y");
$associationOrigin = $person('IASORIGIN', <<<'GEDCOM'
1 NAME Origin /Association/
1 BIRT
2 DATE 2000
2 _GODP Plain Named
2 _ASSO @IASTARGET@
3 RELA Witness of Marriage
2 _ASSO @IASTARGET@
3 RELA Witness of Marriage
1 ASSO @IASTARGET@
2 RELA twin
1 ASSO @IASMISSING@
1 _WITN @IASMISSING@
1 _SPON @IASTARGET@
1 ASSO @IASTARGET@
2 TYPE Landlord
GEDCOM);
$builder = new AssociationEntryBuilder();
$entries = $builder->entries($associationOrigin);
$check(count($entries) === 6, 'Parser retains repeated entries until the grouping stage');
$check($entries[0]->associatedName === 'Plain Named' && $entries[0]->referenceIndividual === $associationOrigin,
    'Literal association names retain their origin');
$check($entries[1]->associatedIndividual === $associationTarget && $entries[1]->associatedName === '',
    'Linked targets are resolved without duplicating their names');
$check($entries[3]->associatedName === '@IASMISSING@' && $entries[3]->associatedIndividual === null,
    'Unresolved proprietary references retain the existing literal fallback');
$check($entries[1]->event !== $entries[3]->event, 'Event context resets after leaving the birth fact');
$check($entries[5]->role === 'Landlord', 'TYPE supplies the role when RELA is absent');

$parser = new AssociationGedcomParser();
$parsed = $parser->parse(<<<'GEDCOM'
0 @IX@ INDI
1 ASSO @IASTARGET@
2 TYPE landlord
2 RELA custom_role
1 ASSO @IASTARGET@
2 RELA
2 TYPE sponsor
1 ASSO @IASTARGET@
2 RELA TRIPLET
1 ASSO invalid reference
1 _GODP
1 BAPM
2 _SPON Named Sponsor
1 CONF
2 _WITNESS Named Witness
GEDCOM);
$check(count($parsed) === 4, 'Invalid references, empty proprietary names and multiple-birth roles are excluded');
$check($parsed[0]->role === 'custom_role' && $parsed[1]->role === 'sponsor',
    'RELA takes precedence; an empty RELA allows TYPE fallback');
$check([$parsed[2]->eventTag, $parsed[3]->eventTag] === ['BAPM', 'CONF'],
    'Sibling events retain their own association context');
$check($parsed[0]->requiresLinkedPerson() && !$parsed[2]->requiresLinkedPerson(),
    'Standard associations require a resolved person while proprietary tags allow names');

$seedPerson = $person('IASSEED', '1 NAME Seed /Association/');
$chainPerson = $person('IASCHAIN', '1 NAME Chain /Association/');
$seedFamily = $records['FASIN'] = new PrivacyFamily('FASIN',
    "0 @FASIN@ FAM\n1 HUSB @IASORIGIN@\n1 WIFE @IASTARGET@", null, $tree);
$outsideFamily = $records['FASOUT'] = new PrivacyFamily('FASOUT',
    "0 @FASOUT@ FAM\n1 HUSB @IASTARGET@", null, $tree);
$seeds = new ExtendedFamilyPartSet();
$seeds->parents = (object) ['groups' => [(object) ['family' => $seedFamily, 'entries' => [
    (object) ['individual' => $seedPerson, 'family' => $outsideFamily],
    (object) ['individual' => $outsideFamily, 'family' => $associationTarget],
    (object) ['individual' => $seedPerson],
]]]];
$seeds->partner_chains = (object) [
    'collectionIndividuals' => [$chainPerson, $outsideFamily],
    'collectionFamilies' => [$seedFamily, $associationTarget],
];
$origins = (new AssociationSeedRecords())->collect($associationOrigin, $seeds);
$check($origins === [$associationOrigin, $seedPerson, $chainPerson, $seedFamily],
    'Origins preserve order, deduplicate, ignore wrong record types and require a selected spouse');

$expectedCounts = ['all' => 5, 'only_F' => 3, 'only_M' => 0, 'only_U' => 0, 'only_N' => 3, 'only_Y' => 0];
foreach ($expectedCounts as $filter => $expected) {
    $part = (new Godparents_witnesses($associationOrigin, $filter))->getEfpObject();
    $check($part->counts->allCount === $expected, 'Association filters and counters remain consistent: ' . $filter);
    if ($expected === 0) {
        $check($part->groups === [], 'Filtering removes the empty association group');
    }
}
$associationOrigin->visible = false;
$check($builder->entries($associationOrigin) === [], 'Hidden origins supply no associations');
$associationOrigin->visible = true;

echo "$checks privacy, calculation and association checks passed\n";
