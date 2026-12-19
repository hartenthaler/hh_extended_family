<?php

declare(strict_types=1);

// php tests/sealing-links.php /path/to/webtrees-with-vendor
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\BiologicalFamilyLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\DegreeGraph;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRoleLoopGraph;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Children;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Parents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\SharedChildrenResolver;

$tree->role = 'none';
$sealingFather = $person('D1', "1 NAME Sealing /Father/\n1 FAMS @FDSEAL@\n1 FAMC @FDORIGIN@");
$sealingMother = $person('D2', "1 NAME Sealing /Mother/\n1 FAMS @FDSEAL@");
$sealedChild = $person('D3', "1 NAME Sealed /Child/\n1 FAMC @FDREAL@\n2 PEDI birth"
    . "\n1 FAMC @FDSEAL@\n2 PEDI sealing\n1 FAMS @FDCHILD@");
$partner = $person('D4', "1 NAME Child /Partner/\n1 FAMS @FDCHILD@\n1 FAMC @FDPARTNER@");
$descendant = $person('D5', "1 NAME Child /Descendant/\n1 FAMC @FDCHILD@");
$partnerParent = $person('D6', "1 NAME Partner /Parent/\n1 FAMS @FDPARTNER@");
$biologicalChild = $person('D7', "1 NAME Biological /Child/\n1 FAMC @FDSEAL@");
$realFather = $person('DR1', "1 NAME Real /Father/\n1 FAMS @FDREAL@");
$realMother = $person('DR2', "1 NAME Real /Mother/\n1 FAMS @FDREAL@");
$sealingGrandfather = $person('D8', "1 NAME Sealing /Grandfather/\n1 FAMS @FDORIGIN@");
$sealingGrandmother = $person('D9', "1 NAME Sealing /Grandmother/\n1 FAMS @FDORIGIN@");
$sealingUncle = $person('D10', "1 NAME Sealing /Uncle/\n1 FAMC @FDORIGIN@\n1 FAMS @FDUNCLE@");
$sealingCousin = $person('D11', "1 NAME Sealing /Cousin/\n1 FAMC @FDUNCLE@");
$records['FDSEAL'] = new PrivacyFamily('FDSEAL',
    "0 @FDSEAL@ FAM\n1 HUSB @D1@\n1 WIFE @D2@\n1 CHIL @D3@\n1 CHIL @D7@", null, $tree);
$records['FDREAL'] = new PrivacyFamily('FDREAL',
    "0 @FDREAL@ FAM\n1 HUSB @DR1@\n1 WIFE @DR2@\n1 CHIL @D3@", null, $tree);
$records['FDCHILD'] = new PrivacyFamily('FDCHILD',
    "0 @FDCHILD@ FAM\n1 HUSB @D3@\n1 WIFE @D4@\n1 CHIL @D5@", null, $tree);
$records['FDPARTNER'] = new PrivacyFamily('FDPARTNER',
    "0 @FDPARTNER@ FAM\n1 HUSB @D6@\n1 CHIL @D4@", null, $tree);
$records['FDORIGIN'] = new PrivacyFamily('FDORIGIN',
    "0 @FDORIGIN@ FAM\n1 HUSB @D8@\n1 WIFE @D9@\n1 CHIL @D1@\n1 CHIL @D10@", null, $tree);
$records['FDUNCLE'] = new PrivacyFamily('FDUNCLE',
    "0 @FDUNCLE@ FAM\n1 HUSB @D10@\n1 CHIL @D11@", null, $tree);
$result = new ExtendedFamily($sealingFather, $makeCalculationConfig([
    'children', 'children_in_law', 'grandchildren', 'great_grandchildren', 'co_parents_in_law',
]));
$children = $result->filters['all']->efp->children->groups;
$check($children[Children::GROUP_CHILDREN_SEALING]->entries[0]->individual->xref() === 'D3',
    'Sealing assignment has its own child group');
$check(count($children[Children::GROUP_CHILDREN_BIO]->entries) === 1
    && $children[Children::GROUP_CHILDREN_BIO]->entries[0]->individual->xref() === 'D7',
    'Sealing assignment is not counted as a biological child');
$memberIds = array_map(static fn ($person): string => $person->xref(),
    iterator_to_array($result->collectAllIndividuals($result->filters['all'])));
$check(in_array('D3', $memberIds, true) && !in_array('D4', $memberIds, true)
    && !in_array('D5', $memberIds, true) && !in_array('D6', $memberIds, true),
    'Sealing child remains visible but supplies no descendant or in-law chain');
$childResult = new ExtendedFamily($sealedChild, $makeCalculationConfig([
    'parents', 'siblings', 'grandparents', 'great_grandparents', 'uncles_and_aunts',
    'uncles_and_aunts_bm', 'grandaunts_uncles', 'cousins',
]));
$parents = $childResult->filters['all']->efp->parents->groups;
$parentIds = array_map(static fn ($entry): string => $entry->individual->xref(),
    $parents['Biological parents']->entries);
$check($parentIds === ['DR1', 'DR2'] && !isset($parents['Social parents']),
    'Sealing assignment supplies neither biological nor social parents');
$sealingParentIds = array_map(static fn ($entry): string => $entry->individual->xref(),
    $parents[Parents::GROUP_PARENTS_SEALING]->entries);
$check($sealingParentIds === ['D1', 'D2'], 'Direct sealing parents have their own displayed group');
foreach ($parents[Parents::GROUP_PARENTS_SEALING]->entries as $entry) {
    $check(in_array('Sealing', $entry->labels, true) && $entry->sosaLabels === [],
        'Sealing parent has the contextual sealing label but no biological SOSA number');
}
$childMemberIds = array_map(static fn ($person): string => $person->xref(),
    iterator_to_array($childResult->collectAllIndividuals($childResult->filters['all'])));
$check(count($childMemberIds) === 5
    && array_diff($childMemberIds, ['D3', 'DR1', 'DR2', 'D1', 'D2']) === [],
    'Sealing parents introduce no biological children, ancestors, siblings or cousins of theirs');
$check($childResult->filters['all']->efp->siblings->counts->allCount === 0
    && $childResult->filters['all']->efp->grandparents->counts->allCount === 0
    && $childResult->filters['all']->efp->uncles_and_aunts->counts->allCount === 0,
    'Derived parts do not traverse the displayed sealing-parent group');
$hiddenSealing = $person('DH', "1 NAME Hidden /Sealing/\n1 FAMC @FDREAL@\n2 PEDI birth"
    . "\n1 FAMC @FDSEAL@\n2 PEDI sealing\n2 RESN confidential");
$hiddenResult = new ExtendedFamily($hiddenSealing, $makeCalculationConfig(['parents']));
$check(!isset($hiddenResult->filters['all']->efp->parents->groups[Parents::GROUP_PARENTS_SEALING]),
    'Protected sealing assignment supplies no sealing-parent group');
$check(array_keys((new BiologicalFamilyLinks())->biologicalParents($sealedChild)) === ['DR1', 'DR2'],
    'Direct-line ancestry excludes sealing-only parents');
$graphPeople = ['D1' => $sealingFather, 'D2' => $sealingMother, 'D3' => $sealedChild, 'D7' => $biologicalChild];
$degree = (new DegreeGraph())->degreeGraph($graphPeople, $graphPeople);
$check(!isset($degree['D1']['D3']) && !isset($degree['D7']['D3']),
    'Sealing alone creates neither parent nor sibling Degree edges');
$loops = (new FamilyRoleLoopGraph())->familyRoleLoopGraph($graphPeople);
$check($loops['adjacency']['D3'] === [], 'Sealing creates no descent edge in role loops');
$sealedOnly = new PrivacyFamily('FDONLY',
    "0 @FDONLY@ FAM\n1 HUSB @D1@\n1 WIFE @D2@\n1 CHIL @DONLY@", null, $tree);
$person('DONLY', "1 NAME Only /Sealing/\n1 FAMC @FDONLY@\n2 PEDI sealing");
$check((new SharedChildrenResolver())->resolve($sealedOnly) === [[], false],
    'Sealing alone does not assert shared biological or social parenthood in family headings');
echo "Targeted sealing classification and traversal checks passed\n";
