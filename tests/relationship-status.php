<?php

declare(strict_types=1);

// php tests/relationship-status.php /path/to/webtrees-with-vendor
// Reuse the real-core privacy fixtures; no database or installed tree is used.
require __DIR__ . '/privacy.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatusResolver;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks;

$resolver = new RelationshipStatusResolver();
$serial = 0;
$otherParent = $person('IP240', "1 NAME Other /Parent/\n1 SEX F");
$makeFamily = static function (string $facts = '', bool $twoParents = true) use (&$serial, &$records, $tree): PrivacyFamily {
    $xref = 'F240_' . ++$serial;
    return $records[$xref] = new PrivacyFamily($xref, '0 @' . $xref . "@ FAM\n1 HUSB @IPUBLIC@\n" . ($twoParents ? "1 WIFE @IP240@\n" : '') . $facts, null, $tree);
};
$expect = static function (string $id, PrivacyFamily $family, string $kind, string $outcome = '', array $children = []) use ($check, $resolver): void {
    $result = $resolver->resolve($family);
    $check([$result->kind, $result->outcome, $result->children] === [$kind, $outcome, $children], $id . ': ' . json_encode([$result->kind, $result->outcome, $result->children], JSON_UNESCAPED_UNICODE));
};
$cases = [
    'S01' => ["1 MARR", 'marriage', ''],
    'S02' => ["1 MARR\n2 TYPE Civil\n2 DATE 1980\n1 MARR\n2 TYPE Religious\n2 DATE 1981", 'marriage', ''],
    'S03' => ["1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 1990", 'marriage', 'divorced'],
    'S04' => ["1 DIV", 'marriage', 'divorced'],
    'S05' => ["1 MARR\n2 DATE 1980\n1 ANUL\n2 DATE 1990", 'marriage', 'annulled'],
    'S06' => ["1 ANUL", 'marriage', 'annulled'],
    'S09' => ["1 ENGA", 'engagement', ''],
    'S10' => ["1 ENGA\n2 DATE 1990\n1 MARR\n2 DATE 1980", 'marriage', ''],
    'S11' => ["1 _NMR", 'partnership', ''],
    'S11-stat' => ["1 _STAT NOT MARRIED", 'partnership', ''],
    'S11-never' => ["1 _STAT NEVER MARRIED", 'partnership', ''],
    'S12' => ["1 _NMR\n2 DATE 1980\n1 _STAT PARTNERSHIP ENDED\n2 DATE 1990", 'partnership', 'ended'],
    'S13' => ['', 'unknown', ''],
    'S15' => ["1 MARR\n1 _STAT NEVER MARRIED", 'unclear', ''],
    'V01' => ["1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 1990\n1 MARR\n2 DATE 2000", 'marriage', 'remarried'],
    'V02' => ["1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 1990\n1 MARR\n2 DATE 2000\n1 DIV\n2 DATE 2010", 'marriage', 'divorced'],
    'V03' => ["1 MARR\n2 DATE 1980\n1 MARR\n2 DATE 1981", 'marriage', ''],
    'V07' => ["1 MARR\n1 DIV", 'marriage', 'divorced'],
    'V08' => ["1 MARR\n1 DIV\n1 MARR\n2 DATE 2000", 'marriage', 'unclear'],
    'V09' => ["1 MARR\n2 DATE BET 1980 AND 1990\n1 DIV\n2 DATE 1985", 'marriage', 'unclear'],
    'V09-approximate' => ["1 MARR\n2 DATE ABT 1980\n1 DIV\n2 DATE 1990\n1 MARR\n2 DATE 2000", 'marriage', 'unclear'],
    'V11' => ["1 MARR\n2 DATE 1980\n1 _SEPR\n2 DATE 1990", 'marriage', 'separated'],
    'V12' => ["1 MARR\n2 DATE 1980\n1 DIVF\n2 DATE 1990", 'marriage', 'divorce-filed'],
    'V13' => ["1 MARB\n1 MARL\n1 MARC\n1 MARS", 'unknown', ''],
    'X01' => ["1 _NMR\n2 DATE 1970\n1 MARR\n2 DATE 1980", 'marriage', ''],
    'X02' => ["1 _STAT NOT MARRIED\n1 MARR", 'unclear', ''],
    'X03' => ["1 _STAT UNKNOWN", 'unknown', ''],
    'X04' => ["1 _STAT arbitrary text", 'unknown', ''],
    'X05' => ["1 MARR N", 'unknown', ''],
    'X06' => ["1 MARR\n1 DIV N", 'marriage', ''],
    'X07' => ["1 NO MARR", 'partnership', ''],
    'X08' => ["1 MARR\n1 NO DIV", 'marriage', ''],
    'X09' => ["1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 1990\n1 ANUL\n2 DATE 2000", 'marriage', 'unclear'],
    'X10' => ["1 _NMR\n1 _SEPR", 'partnership', ''],
    'X11' => ["1 DIVF", 'unknown', ''],
    'X14' => ["1 MARR\n2 DATE 1980\n1 _SEPR\n2 DATE 1970", 'marriage', ''],
    'X15' => ["1 MARR\n2 DATE 1980\n1 DIVF\n2 DATE 1970", 'marriage', ''],
];
foreach ($cases as $id => [$facts, $kind, $outcome]) {
    $expect($id, $makeFamily($facts), $kind, $outcome);
    $chunks = preg_split('/\n(?=1 )/', $facts);
    $expect($id . '-reordered', $makeFamily(implode("\n", array_reverse($chunks))), $kind, $outcome);
}

// Visible death must belong to a visible spouse of this exact family.
$otherParent = $person('IP240', "1 NAME Other /Parent/\n1 DEAT\n2 DATE 2000");
$expect('S07', $makeFamily("1 MARR\n2 DATE 1980"), 'marriage', 'death');
$expect('S08', $makeFamily("1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 1990"), 'marriage', 'divorced');
$expect('V10-undated-marriage', $makeFamily('1 MARR'), 'marriage', 'death');
$expect('X12', $makeFamily("1 MARR\n2 DATE 2010"), 'marriage', 'unclear');
$expect('X13', $makeFamily("1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 2010"), 'marriage', 'unclear');
$otherParent = $person('IP240', "1 NAME Other /Parent/\n1 DEAT\n2 DATE 2000\n2 RESN confidential");
$expect('P05', $makeFamily("1 MARR\n2 DATE 1980"), 'marriage');
foreach (['', ' Y'] as $deathValue) {
    $otherParent = $person('IP240', '1 NAME Other /Parent/' . "\n1 DEAT" . $deathValue);
    $expect('S07-undated-death-' . trim($deathValue), $makeFamily("1 MARR\n2 DATE 1980"), 'marriage', 'death');
    $expect('S07-both-undated-' . trim($deathValue), $makeFamily('1 MARR'), 'marriage', 'death');
    $expect('S08-undated-death-' . trim($deathValue), $makeFamily("1 MARR\n1 DIV"), 'marriage', 'divorced');
    $expect('S06-undated-death-' . trim($deathValue), $makeFamily("1 MARR\n1 ANUL"), 'marriage', 'annulled');
    $expect('S09-death-not-marriage-' . trim($deathValue), $makeFamily('1 ENGA'), 'engagement');
    $expect('V01-remarried-undated-death-' . trim($deathValue), $makeFamily("1 MARR\n2 DATE 1980\n1 DIV\n2 DATE 1990\n1 MARR\n2 DATE 2000"), 'marriage', 'death');
}
$otherParent = $person('IP240', "1 NAME Other /Parent/\n1 DEAT N");
$expect('P05-negated-death', $makeFamily('1 MARR'), 'marriage');
$otherParent = $person('IP240', "1 NAME Other /Parent/\n1 DEAT\n2 RESN confidential");
$expect('P05-undated-private-death', $makeFamily('1 MARR'), 'marriage');
$otherParent = $person('IP240', "1 NAME Other /Parent/\n1 DEAT\n2 DATE BET 1980 AND 1990");
$expect('V10-overlapping-dates', $makeFamily("1 MARR\n2 DATE 1985"), 'marriage');
$otherParent = $person('IP240', '1 NAME Other /Parent/');

// Parentage: family CHIL plus visible reciprocal FAMC, no PEDI => birth.
$childFamily = static function (string $pedi = '', string $extra = '', string $familyFacts = '') use ($makeFamily, $person, &$serial): PrivacyFamily {
    $childId = 'IC240_' . ++$serial;
    $family = $makeFamily("1 CHIL @" . $childId . "@\n" . $familyFacts);
    $person($childId, '1 NAME Child /Fixture/' . "\n1 FAMC @" . $family->xref() . "@\n" . $pedi . $extra);
    return $family;
};
foreach (['' => 'birth', "2 PEDI birth\n" => 'birth', "2 PEDI adopted\n" => 'adopted', "2 PEDI foster\n" => 'foster', "2 PEDI rada\n" => 'rada', "2 PEDI unknown\n" => 'unspecified'] as $pedi => $type) {
    $expect('K01-' . $type . '-' . strlen($pedi), $childFamily($pedi), 'parents', '', [$type]);
}
$expect('K09', $makeFamily(), 'unknown');
$expect('K10', $makeFamily('1 NCHI 0'), 'unknown', '', ['none']);
$expect('K11', $childFamily('', '', '1 NCHI 0'), 'parents', '', ['birth']);
$expect('K11-counts', $makeFamily("1 NCHI 0\n1 NCHI 2"), 'parents');
$expect('K12', $childFamily("2 STAT disproven\n"), 'unknown');
$expect('P04', $childFamily("2 PEDI adopted\n2 RESN confidential\n"), 'parents');
$expect('P01', $makeFamily("1 MARR\n1 DIV\n2 RESN confidential"), 'marriage');
$expect('P02', $makeFamily("1 MARR\n2 RESN confidential"), 'unknown');
$privateFamily = $makeFamily('1 MARR');
$privateFamily->visible = false;
$expect('P02-record', $privateFamily, 'unknown');
$tree->role = 'admin';
$expect('P02-manager', $privateFamily, 'marriage');
$tree->role = 'none';
$check($resolver->resolve($makeFamily("1 MARR\n1 DIV\n2 RESN confidential"))->history === $resolver->resolve($makeFamily('1 MARR'))->history, 'P02-hidden-history: restricted facts do not enter result');

// Two connections of the same pair are independent, with no arbitrary fallback.
$first = $makeFamily("1 MARR\n1 DIV");
$second = $makeFamily("1 MARR");
$expect('V04-first', $first, 'marriage', 'divorced');
$expect('V04-second', $second, 'marriage');

// Adoption detail belongs to this FAM, not to another family of the child.
foreach (['BOTH' => 'adopted', 'HUSB' => 'unspecified', 'WIFE' => 'unspecified', '' => 'unspecified'] as $adoptedBy => $type) {
    $fam = $makeFamily();
    $id = 'IAD240_' . ++$serial;
    $records[$fam->xref()] = $fam = new PrivacyFamily($fam->xref(), $fam->gedcom() . "\n1 CHIL @" . $id . '@', null, $tree);
    $person($id, "1 NAME Adopted /Child/\n1 FAMC @" . $fam->xref() . "@\n1 ADOP\n2 FAMC @" . $fam->xref() . '@' . ($adoptedBy === '' ? '' : "\n3 ADOP " . $adoptedBy));
    $expect('K07-adoption-' . $adoptedBy, $fam, 'parents', '', [$type]);
}
$fam = $makeFamily('1 CHIL @IPRIVATE@');
$expect('P03-hidden-child', $fam, 'unknown');
$fam = $makeFamily("1 CHIL @IPUBLIC@\n2 RESN confidential");
$expect('P03-hidden-link', $fam, 'unknown');
$person('ICHILONLY240', '1 NAME Child /No reciprocal link/');
// CHIL alone does not establish a reciprocal, confirmed biological parent assignment.
$expect('K01-CHIL-only', $makeFamily('1 CHIL @ICHILONLY240@'), 'parents', '', ['unspecified']);
$expect('K08-other-family', $makeFamily(), 'unknown');

// Mixed PEDI types are additive across children, never across families.
$fam = $makeFamily("1 CHIL @IMIX240A@\n1 CHIL @IMIX240B@");
$person('IMIX240A', "1 NAME Biological /Child/\n1 FAMC @" . $fam->xref() . '@');
$person('IMIX240B', "1 NAME Adopted /Child/\n1 FAMC @" . $fam->xref() . "@\n2 PEDI adopted");
$expect('K06', $fam, 'parents', '', ['birth', 'adopted']);
$fam = $makeFamily("1 CHIL @ICONFLICT240@\n2 _FREL birth\n2 _MREL birth");
$person('ICONFLICT240', "1 NAME Conflicting /Child/\n1 FAMC @" . $fam->xref() . "@\n2 PEDI birth\n1 ADOP\n2 FAMC @" . $fam->xref() . "@\n3 ADOP BOTH");
$expect('K12-contradiction', $fam, 'parents', '', ['unspecified']);

// Exercise the actual group constructors and deduplication, not just resolver.
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyPart;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Partners;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceDisplayConfig;

$group = (new FamilyPart('fixture', $public, [], $first, $resolver->resolve($first), [], ''))->getFamilyPart();
$check($group->entries[0]->familyStatus->outcome === 'divorced', 'Actual FamilyPart constructor accepts structured result');
$partners = (new ReflectionClass(Partners::class))->newInstanceWithoutConstructor();
(new ReflectionProperty(ExtendedFamilyPart::class, 'efpObject'))->setValue($partners, (object) ['groups' => []]);
(new ReflectionProperty(ExtendedFamilyPart::class, 'proband'))->setValue($partners, $public);
(new ReflectionProperty(ExtendedFamilyPart::class, 'placeDisplay'))->setValue($partners, new PlaceDisplayConfig());
$add = new ReflectionMethod(Partners::class, 'addIndividualToFamily');
foreach ([$first, $first, $second] as $familyConnection) {
    $add->invoke($partners, new IndividualFamily($otherParent, $familyConnection, $public));
}
$partnerEntries = $partners->getEfpObject()->groups[$public->xref()]->entries;
$check(count($partnerEntries) === 2, 'V04-group: both FAMs retained, exact duplicate suppressed');
$individuals = (new ReflectionMethod(ExtendedFamilyPart::class, 'individualsFromEntries'))->invoke($partners, $partnerEntries);
$check(count($individuals) === 1, 'V04-count: two family connections still count as one partner');
$check($partnerEntries[0]->familyStatus->outcome === 'divorced' && $partnerEntries[1]->familyStatus->outcome === '', 'V04-status: each heading retains its own status');

$hiddenConnection = $makeFamily('1 ANUL');
$hiddenConnection->visible = false;
$add->invoke($partners, new IndividualFamily($otherParent, $hiddenConnection, $public));
$check(count($partners->getEfpObject()->groups[$public->xref()]->entries) === 2, 'P06: hidden additional FAM does not create another heading');
$visibleLinksHiddenParent = $childFamily();
$expect('P04-visible-parent-baseline', $visibleLinksHiddenParent, 'parents', '', ['birth']);
$otherParent->visible = false;
$expect('P04-hidden-parent', $visibleLinksHiddenParent, 'parents');
$otherParent->visible = true;

foreach ([['birth', 'adopted', 'unspecified'], ['birth', 'birth', 'birth'], ['adopted', 'adopted', 'adopted'], ['unknown', 'birth', 'unspecified']] as [$fatherType, $motherType, $type]) {
    $childId = 'IREL240_' . ++$serial;
    $fam = $makeFamily('1 CHIL @' . $childId . "@\n2 _FREL " . $fatherType . "\n2 _MREL " . $motherType);
    $person($childId, "1 NAME Parent-specific /Child/\n1 FAMC @" . $fam->xref() . '@');
    $expect('K07-parent-specific-' . $fatherType . '-' . $motherType, $fam, 'parents', '', [$type]);
}

$partnerGroup = $partners->getEfpObject()->groups[$public->xref()];
$partnerHeadings = '';
foreach ($partnerGroup->entries as $partnerEntry) {
    $partnerHeadings .= $render('partials/family-part-renderers/grouped-headings/partners.phtml', ['entry' => $partnerEntry, 'group' => $partnerGroup, 'extfam_obj' => (object) ['proband' => (object) ['indi' => $public]]]);
}
$check(substr_count($partnerHeadings, '<h5>') === 2 && str_contains($partnerHeadings, 'Marriage — divorced'), 'V04-render: real partner headings preserve separate connections');

use Hartenthaler\Webtrees\Module\ExtendedFamily\Parents_in_law;
$pilProband = $person('IPIL0', "1 NAME Proband /Fixture/\n1 FAMS @FPIL1@\n1 FAMS @FPIL2@");
$pilPartner = $person('IPIL1', "1 NAME Partner /Fixture/");
$pilParent = $person('IPIL2', "1 NAME Parent /Fixture/");
foreach (['FPIL1' => "1 MARR\n1 DIV", 'FPIL2' => '1 MARR'] as $xref => $facts) {
    $records[$xref] = new PrivacyFamily($xref, '0 @' . $xref . "@ FAM\n1 HUSB @IPIL0@\n1 WIFE @IPIL1@\n" . $facts, null, $tree);
}
$pilParentFamily = $records['FPILP'] = new PrivacyFamily('FPILP', "0 @FPILP@ FAM\n1 HUSB @IPIL2@", null, $tree);
$pil = (new ReflectionClass(Parents_in_law::class))->newInstanceWithoutConstructor();
foreach (['efpObject' => (object) ['groups' => []], 'proband' => $pilProband, 'placeDisplay' => new PlaceDisplayConfig()] as $property => $value) {
    (new ReflectionProperty(ExtendedFamilyPart::class, $property))->setValue($pil, $value);
}
$pilAdd = new ReflectionMethod(Parents_in_law::class, 'addIndividualToFamily');
$pilAdd->invoke($pil, new IndividualFamily($pilParent, $pilParentFamily, $pilPartner));
$pilConnections = $pil->getEfpObject()->groups[0]->partnerFamilies;
$check(count($pilConnections) === 2 && isset($pilConnections['FPIL1'], $pilConnections['FPIL2']), 'V04-parents-in-law: preserve both FAMs, never overwrite with last one');

// By-marriage uncles/aunts must describe their union with the proband's
// uncle/aunt, not the marriage in the uncle/aunt's family of origin.
use Hartenthaler\Webtrees\Module\ExtendedFamily\Uncles_and_aunts_bm;
$uncle = $person('IUA240', "1 NAME Uncle /Fixture/\n1 FAMC @FUA_ORIGIN@\n1 FAMS @FUA_DIV@\n1 FAMS @FUA_PARTNER@");
$unclePartner = $person('IUA_PARTNER240', '1 NAME Partner /Fixture/');
$records['FUA_ORIGIN'] = new PrivacyFamily('FUA_ORIGIN', "0 @FUA_ORIGIN@ FAM\n1 HUSB @IPUBLIC@\n1 CHIL @IUA240@\n1 MARR", null, $tree);
foreach (['FUA_DIV' => "1 MARR\n1 DIV", 'FUA_PARTNER' => '1 _NMR'] as $xref => $facts) {
    $records[$xref] = new PrivacyFamily($xref, '0 @' . $xref . "@ FAM\n1 HUSB @IUA240@\n1 WIFE @IUA_PARTNER240@\n" . $facts, null, $tree);
}
$unclesByMarriage = (new ReflectionClass(Uncles_and_aunts_bm::class))->newInstanceWithoutConstructor();
foreach (['efpObject' => (object) ['groups' => []], 'proband' => $public, 'placeDisplay' => new PlaceDisplayConfig()] as $property => $value) {
    (new ReflectionProperty(ExtendedFamilyPart::class, $property))->setValue($unclesByMarriage, $value);
}
$groupName = Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_BIO_PARENT;
(new ReflectionMethod(Uncles_and_aunts_bm::class, 'addPartnersOfUncleOrAunt'))->invoke($unclesByMarriage, $uncle, $public, $groupName);
$uaGroup = $unclesByMarriage->getEfpObject()->groups[$groupName];
$check(count($uaGroup->entries) === 2, 'Uncle/aunt retains both concrete partner connections');
$prev_id = '';
foreach ($uaGroup->entries as $entry) {
    $html = $render('partials/family-part-renderers/grouped-headings/reference-person.phtml', ['entry' => $entry, 'group' => $uaGroup, 'coreLabels' => PersonLabels::coreRelationshipLabels(), 'prev_id' => $prev_id]);
    $expectedLabel = $entry->family->xref() === 'FUA_DIV' ? 'Marriage — divorced' : 'Non-marital partnership';
    $check(str_contains($html, $expectedLabel) && str_contains($html, RecordLinks::recordLink($entry->family)), 'Uncle/aunt heading uses its partner family status and family link');
    $check(!str_contains($html, 'FUA_ORIGIN'), 'Uncle/aunt heading does not link to family of origin');
    $prev_id = $uncle->xref() . ':' . $entry->family->xref();
}

// Siblings of a partner refer to the proband/partner union. The partner's
// family of origin only supplies siblings, never the displayed union status.
use Hartenthaler\Webtrees\Module\ExtendedFamily\Siblings_in_law;
$spProband = $person('ISP_PROB', "1 NAME Proband /Union/\n1 FAMS @FSP_UNION@");
$spPartner = $person('ISP_PARTNER', "1 NAME Partner /Union/\n1 FAMS @FSP_UNION@\n1 FAMC @FSP_ORIGIN@");
$spSibling = $person('ISP_SIB', "1 NAME Sibling /Partner/\n1 FAMC @FSP_ORIGIN@");
$person('ISP_PARENT', "1 NAME Parent /Origin/\n1 FAMS @FSP_ORIGIN@");
$records['FSP_ORIGIN'] = new PrivacyFamily('FSP_ORIGIN', "0 @FSP_ORIGIN@ FAM\n1 HUSB @ISP_PARENT@\n1 CHIL @ISP_PARTNER@\n1 CHIL @ISP_SIB@\n1 MARR", null, $tree);
$spUnion = $records['FSP_UNION'] = new PrivacyFamily('FSP_UNION', "0 @FSP_UNION@ FAM\n1 HUSB @ISP_PROB@\n1 WIFE @ISP_PARTNER@\n1 DIV", null, $tree);
$siblingsInLaw = (new ReflectionClass(Siblings_in_law::class))->newInstanceWithoutConstructor();
foreach (['efpObject' => (object) ['groups' => []], 'proband' => $spProband, 'placeDisplay' => new PlaceDisplayConfig(), 'placeFormat' => 0] as $property => $value) {
    (new ReflectionProperty(ExtendedFamilyPart::class, $property))->setValue($siblingsInLaw, $value);
}
(new ReflectionMethod(Siblings_in_law::class, 'addSiblingsOfPartner'))->invoke($siblingsInLaw, new IndividualFamily($spPartner, $spUnion, $spProband));
$spGroup = $siblingsInLaw->getEfpObject()->groups[Siblings_in_law::GROUP_SIBLINGSINLAW_SIBOFP];
$check(count($spGroup->entries) === 1 && $spGroup->entries[0]->family->xref() === 'FSP_UNION', 'Partner sibling entry retains the proband/partner family');
$html = $render('partials/family-part-renderers/grouped-headings/reference-person.phtml', ['entry' => $spGroup->entries[0], 'group' => $spGroup, 'coreLabels' => PersonLabels::coreRelationshipLabels(), 'prev_id' => '']);
$check(str_contains($html, 'Marriage — divorced:&nbsp;' . RecordLinks::recordLink($spUnion)), 'Partner sibling heading includes status, colon and proband/partner family link');
$check(!str_contains($html, 'FSP_ORIGIN') && !str_contains($html, 'Parent /Origin/'), 'Partner sibling heading does not use the partner family of origin');

echo "Relationship matrix, privacy and chronology checks passed ($checks total checks)\n";
