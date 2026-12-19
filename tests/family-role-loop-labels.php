<?php

declare(strict_types=1);

// php tests/family-role-loop-labels.php /path/to/webtrees-with-vendor
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRoleLoopGraph;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRoleLoopDetector;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRoleLoopSearch;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRecords;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\FamilyRoleLoopRelationLabel;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ParentChildRelation;

$tree->role = 'none';
$loopParent = $person('ILOOPP', "1 NAME Parent /Loop/\n1 FAMS @FLOOP@");
$loopMother = $person('ILOOPM', "1 NAME Mother /Loop/\n1 FAMS @FLOOP@");
$makeLoopChild = static function (string $pedi, string $extra = '', string $childAttributes = '')
    use ($person, &$records, $tree) {
    $records['FLOOP'] = new PrivacyFamily('FLOOP', "0 @FLOOP@ FAM\n1 HUSB @ILOOPP@\n1 WIFE @ILOOPM@"
        . "\n1 CHIL @ILOOPC@" . $childAttributes, null, $tree);
    return $person('ILOOPC', "1 NAME Child /Loop/\n1 FAMC @FLOOP@" . $pedi . $extra);
};
foreach ([
    ['adopted', 'ADOPTED', 'adoptive parent of', 'adopted child of'],
    ['foster', 'FOSTER', 'foster parent of', 'foster child of'],
    ['rada', 'RADA', 'parent by Rada of', 'child by Rada of'],
] as [$pedi, $type, $forward, $backward]) {
    $loopChild = $makeLoopChild("\n2 PEDI " . $pedi);
    $graph = (new FamilyRoleLoopGraph())->familyRoleLoopGraph([
        'ILOOPP' => $loopParent, 'ILOOPM' => $loopMother, 'ILOOPC' => $loopChild,
    ]);
    $edge = array_values(array_filter($graph['adjacency']['ILOOPP'],
        static fn (array $edge): bool => $edge['type'] === 'descent'))[0];
    $check($edge['parentage'] === $type, 'Real role-loop graph retains ' . $type . ' on the parent-child edge');
    $check(FamilyRoleLoopRelationLabel::label($edge, 'ILOOPP') === $forward,
        'Forward label identifies ' . $type);
    $check(FamilyRoleLoopRelationLabel::label($edge, 'ILOOPC') === $backward,
        'Reverse label identifies ' . $type);
}
$loopChild = $makeLoopChild("\n2 PEDI adopted", "\n1 ADOP\n2 FAMC @FLOOP@\n3 ADOP HUSB");
$check(ParentChildRelation::type($loopParent, $loopChild, $records['FLOOP']) === 'ADOPTED'
    && ParentChildRelation::type($loopMother, $loopChild, $records['FLOOP']) === null,
    'HUSB-only adoption does not label the other parent as adoptive');
$loopChild = $makeLoopChild('', '', "\n2 _FREL Adopted\n2 _MREL Birth");
$check(ParentChildRelation::type($loopParent, $loopChild, $records['FLOOP']) === 'ADOPTED'
    && ParentChildRelation::type($loopMother, $loopChild, $records['FLOOP']) === 'BIRTH',
    'Visible parent-specific FREL/MREL distinguish adoption and birth');
$loopChild = $makeLoopChild("\n2 PEDI birth", "\n1 ADOP\n2 FAMC @FLOOP@\n3 ADOP HUSB\n2 RESN confidential");
$check(ParentChildRelation::type($loopParent, $loopChild, $records['FLOOP']) === 'BIRTH',
    'Protected adoption data does not enter a role-loop label');
$loopChild = $makeLoopChild("\n2 PEDI adopted", "\n1 ADOP\n2 FAMC @OTHER@\n3 ADOP HUSB"
    . "\n2 FAMC @FLOOP@\n3 ADOP WIFE");
$check(ParentChildRelation::type($loopParent, $loopChild, $records['FLOOP']) === null
    && ParentChildRelation::type($loopMother, $loopChild, $records['FLOOP']) === 'ADOPTED',
    'Adoption targets are matched to the correct family subrecord');
$loopChild->visible = false;
$check(ParentChildRelation::type($loopMother, $loopChild, $records['FLOOP']) === null,
    'Private placeholder receives no precise adoption label');

// Exercise the actual detector and returned steps, not just the label formatter.
$loopGrandparent = $person('ILOOPG', "1 NAME Grandparent /Loop/\n1 FAMS @FLOOPCOUPLE@\n1 FAMS @FLOOPORIGIN@");
$loopMother = $person('ILOOPM', "1 NAME Mother /Loop/\n1 FAMS @FLOOPCOUPLE@\n1 FAMS @FLOOP@");
$loopParent = $person('ILOOPP', "1 NAME Adoptive /Parent/\n1 FAMS @FLOOP@\n1 FAMC @FLOOPORIGIN@");
$loopChild = $makeLoopChild("\n2 PEDI adopted", "\n1 ADOP\n2 FAMC @FLOOP@\n3 ADOP HUSB");
$records['FLOOPCOUPLE'] = new PrivacyFamily('FLOOPCOUPLE',
    "0 @FLOOPCOUPLE@ FAM\n1 HUSB @ILOOPG@\n1 WIFE @ILOOPM@", null, $tree);
$records['FLOOPORIGIN'] = new PrivacyFamily('FLOOPORIGIN',
    "0 @FLOOPORIGIN@ FAM\n1 HUSB @ILOOPG@\n1 CHIL @ILOOPP@", null, $tree);
$proband = clone $calculated->proband;
$proband->indi = $loopGrandparent;
$result = (object) ['efp' => (object) ['children' => (object) ['groups' => [(object) ['entries' => [
    (object) ['individual' => $loopParent], (object) ['individual' => $loopMother],
    (object) ['individual' => $loopChild],
]]]]]];
$detector = new FamilyRoleLoopDetector(new FamilyRecords($proband, $makeCalculationConfig(['children'])),
    new FamilyRoleLoopGraph(), new FamilyRoleLoopSearch());
$summary = $detector->familyRoleLoopSummary($result);
$labels = [];
foreach ($summary->loops as $loop) {
    foreach ($loop->steps as $step) {
        $labels[] = $step->relationToNext;
    }
}
$check($summary->hasAny() && (in_array('adoptive parent of', $labels, true)
    || in_array('adopted child of', $labels, true)), 'Real detected loop includes the adoption-specific label');
echo "Targeted role-loop parentage-label checks passed\n";
