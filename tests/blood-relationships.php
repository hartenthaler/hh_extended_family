<?php

declare(strict_types=1);

// php tests/blood-relationships.php <webtrees-root>
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\BloodRelationships;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartRegistry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\BloodRelationshipBadge;

$grandfather = $person('IBG', '1 NAME Grandfather /Blood/');
$grandmother = $person('IBGM', '1 NAME Grandmother /Blood/');
$father = $person('IBF', "1 NAME Father /Blood/\n1 FAMC @FBG@");
$uncle = $person('IBU', "1 NAME Uncle /Blood/\n1 FAMC @FBG@");
$mother = $person('IBM', '1 NAME Mother /Blood/');
$ego = $person('IBE', "1 NAME Ego /Blood/\n1 FAMC @FBP@");
$sibling = $person('IBS', "1 NAME Sibling /Blood/\n1 FAMC @FBP@\n2 PEDI birth");
$cousin = $person('IBC', "1 NAME Cousin /Blood/\n1 FAMC @FBU@");
$partner = $person('IBPART', '1 NAME Partner /Blood/');
$child = $person('IBCH', "1 NAME Child /Blood/\n1 FAMC @FBC@");
$half = $person('IBHALF', "1 NAME Half /Blood/\n1 FAMC @FBH@");
$adopted = $person('IBAD', "1 NAME Adopted /Blood/\n1 FAMC @FBP@\n2 PEDI adopted");
$foster = $person('IBFO', "1 NAME Foster /Blood/\n1 FAMC @FBP@\n2 PEDI foster");
$rada = $person('IBRA', "1 NAME Rada /Blood/\n1 FAMC @FBP@\n2 PEDI rada");
$challenged = $person('IBUNC', "1 NAME Challenged /Blood/\n1 FAMC @FBP@\n2 STAT challenged");
$disproven = $person('IBDIS', "1 NAME Disproven /Blood/\n1 FAMC @FBP@\n2 STAT disproven");
$adoptionEvent = $person('IBAE', "1 NAME Adoption /Blood/\n1 FAMC @FBP@\n1 ADOP\n2 FAMC @FBP@\n3 ADOP BOTH");
$privateLink = $person('IBPL', "1 NAME Link /Blood/\n1 FAMC @FBP@\n2 RESN confidential");
$conflict = $person('IBCON', "1 NAME Conflict /Blood/\n1 FAMC @FBP@\n2 PEDI birth\n1 FAMC @FBP@\n2 PEDI adopted");
$makeBloodFamily = static function (string $xref, array $parents, array $children) use (&$records, $tree): void {
    $gedcom = "0 @$xref@ FAM";
    foreach ($parents as $index => $parent) {
        $gedcom .= "\n1 " . ($index === 0 ? 'HUSB' : 'WIFE') . ' @' . $parent->xref() . '@';
    }
    foreach ($children as $child) {
        $gedcom .= "\n1 CHIL @" . $child->xref() . '@';
    }
    $records[$xref] = new PrivacyFamily($xref, $gedcom, null, $tree);
};
$makeBloodFamily('FBG', [$grandfather, $grandmother], [$father, $uncle]);
$makeBloodFamily('FBP', [$father, $mother], [$ego, $sibling, $adopted, $foster, $rada, $challenged,
    $disproven, $adoptionEvent, $privateLink, $conflict]);
$makeBloodFamily('FBU', [$uncle], [$cousin]);
$makeBloodFamily('FBC', [$ego, $partner], [$child]);
$makeBloodFamily('FBH', [$father], [$half]);
$relationships = new BloodRelationships($ego);
foreach ([$father, $mother, $sibling, $half, $cousin, $uncle, $grandfather, $grandmother, $child] as $relative) {
    $check($relationships->isEstablished($relative), 'Biological link established for ' . $relative->xref());
}
foreach ([$ego, $partner, $adopted, $foster, $rada, $challenged, $disproven, $adoptionEvent,
    $privateLink, $conflict] as $unconfirmed) {
    $check(!$relationships->isEstablished($unconfirmed), 'No unsupported positive for ' . $unconfirmed->xref());
}
$records['FBG']->visible = false;
$check(!(new BloodRelationships($ego))->isEstablished($cousin), 'Hidden common-ancestor family is not evidence');
$records['FBG']->visible = true;
$father->visible = false;
$tree->preferences['SHOW_PRIVATE_RELATIONSHIPS'] = '1';
$check(!(new BloodRelationships($ego))->isEstablished($cousin), 'Private intermediate record is not evidence');
$father->visible = true;
$check(!(new BloodRelationships($ego))->isEstablished($privateLink), 'Private FAMC remains unavailable');
$tree->preferences['SHOW_PRIVATE_RELATIONSHIPS'] = '0';
$check(!(new BloodRelationships($ego, lookupLimit: 0))->isEstablished($sibling), 'Budget exhaustion gives no label');
$loop = $person('IBLOOP', "1 NAME Cycle /Blood/\n1 FAMC @FBLOOP@");
$makeBloodFamily('FBLOOP', [$loop], [$loop]);
$check(!(new BloodRelationships($ego))->isEstablished($loop), 'Invalid self-parent loop terminates without proof');
$hiddenAdoption = $person('IBHA', "1 NAME Hidden adoption /Blood/\n1 FAMC @FBP@\n1 ADOP\n2 RESN confidential");
$makeBloodFamily('FBP', [$father, $mother], [$ego, $sibling, $hiddenAdoption]);
$check(!(new BloodRelationships($ego))->isEstablished($hiddenAdoption),
    'Unavailable parentage evidence cannot be replaced with a biological assumption');
$hiddenChildLink = $person('IBHC', "1 NAME Hidden child link /Blood/\n1 FAMC @FBHC@");
$records['FBHC'] = new PrivacyFamily('FBHC',
    "0 @FBHC@ FAM\n1 HUSB @IBF@\n1 CHIL @IBHC@\n2 RESN confidential", null, $tree);
$check(!(new BloodRelationships($ego))->isEstablished($hiddenChildLink), 'A confidential reciprocal link is not evidence');
$hiddenParentLink = $person('IBHP', "1 NAME Hidden parent link /Blood/\n1 FAMC @FBHP@");
$records['FBHP'] = new PrivacyFamily('FBHP',
    "0 @FBHP@ FAM\n1 HUSB @IBF@\n2 RESN confidential\n1 CHIL @IBHP@", null, $tree);
$check(!(new BloodRelationships($ego))->isEstablished($hiddenParentLink), 'A confidential parent link is not evidence');
$config = $makeCalculationConfig([]);
$config->showBloodRelationships = true;
$config->familyPartParameters = FamilyPartRegistry::getFamilyPartParameters();
$context = (object) ['config' => $config, 'bloodRelationships' => $relationships];
$badge = BloodRelationshipBadge::render($cousin, $context, 'cousins');
$exception = BloodRelationshipBadge::render($cousin, $context, 'partners');
$check(str_contains($badge, 'Biologically related') && !str_contains($badge, 'exception'), 'Normal positive label');
$check(str_contains($exception, 'Also biologically related') && str_contains($exception, 'This additional connection is based on the recorded family relationships.'), 'Additional biological relationship label');
$check(!str_contains($badge, '%') && !str_contains($exception, '%'), 'No individual percentage in phase 1');
$check(BloodRelationshipBadge::render($partner, $context, 'partners') === '', 'No negative label for an unproven relation');
$config->showThumbnail = false;
$config->showRelationshipToProband = false;
$config->useCompactDesign = true;
$context->proband = (object) ['indi' => $ego];
$variables = [
    'extfam_obj' => $context, 'entry' => (object) ['labels' => [], 'sosaLabels' => [], 'degrees' => []],
    'indi' => $cousin, 'i' => 1, 'propName' => 'partners',
];
$html = $render('partials/person-box.phtml', $variables);
$check(str_contains($html, 'Also biologically related'), 'Compact person box contains additional-relationship badge');
$config->useCompactDesign = false;
$html = $render('partials/person-box.phtml', $variables);
$check(str_contains($html, 'Also biologically related'), 'Enriched person box contains additional-relationship badge');
$cousin->visible = false;
$check(!str_contains($render('partials/person-box.phtml', $variables), 'hh-blood-relationship'),
    'Private person box does not show evidence, even after a previous positive');
$cousin->visible = true;
$check(!(new BloodRelationships($ego))->isEstablished($hiddenName), 'Name privacy prevents a positive badge');
$config->showBloodRelationships = false;
$check(BloodRelationshipBadge::render($cousin, $context, 'cousins') === '', 'Administrator can hide badges');
echo "$checks privacy, calculation and blood-relationship checks passed\n";
