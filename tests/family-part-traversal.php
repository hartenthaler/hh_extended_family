<?php

declare(strict_types=1);

// php tests/family-part-traversal.php /path/to/webtrees [snapshot.json]
// Small, fictional graph; real core relationship/fact/privacy methods; no database.
require __DIR__ . '/privacy.php';

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyPart;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\IndividualFamily;

class FamilyPartTraversalProbe extends ExtendedFamilyPart
{
    protected function addEfpMembers() {}

    public function inspect(string $method, mixed ...$arguments): mixed
    {
        return $this->$method(...$arguments);
    }
}

$families = [
    'FTBIRTH' => ['BF', 'BM', ['P', 'FULL', 'REJECTED'], '1 MARR\n2 DATE 1980'],
    'FTOLD' => ['BF', 'OLD', ['HALF'], '1 DIV\n2 DATE 1970'],
    'FTSTEP' => ['BF', 'STEP', ['STEPCHILD'], '1 MARR\n2 DATE 1990'],
    'FTPATCH' => ['PATCH', 'STEP', [], '1 ENGA\n2 DATE 1995'],
    'FTSOCIAL' => ['AF', 'AM', ['P'], ''],
    'FTSEAL' => ['SF', 'SM', ['P'], ''],
    'FTGP' => ['GF', 'GM', ['BF', 'UNCLE'], '1 MARR\n2 DATE 1950'],
    'FTCOUSIN' => ['UNCLE', 'AUNT', ['COUSIN'], ''],
    'FTGGP' => ['GGF', 'GGM', ['GF'], ''],
];
$personal = [
    'P' => "1 SEX X\n1 BIRT\n2 DATE 1985",
    'FULL' => "1 SEX F\n1 BIRT\n2 DATE 1982\n1 DEAT\n2 DATE 2020",
    'REJECTED' => '1 SEX M',
    'HALF' => '1 SEX M', 'STEPCHILD' => '1 SEX U',
];
$links = [];
$familyGedcom = [];
foreach ($families as $xref => [$fatherId, $motherId, $children, $events]) {
    $gedcom = "0 @$xref@ FAM\n1 HUSB @$fatherId@\n1 WIFE @$motherId@";
    foreach ([$fatherId, $motherId] as $parentId) {
        $links[$parentId][] = "1 FAMS @$xref@";
    }
    foreach ($children as $childId) {
        $gedcom .= "\n1 CHIL @$childId@";
        $pedi = match ($xref) {
            'FTSOCIAL' => "\n2 PEDI foster", 'FTSEAL' => "\n2 PEDI sealing", default => '',
        };
        $status = $childId === 'REJECTED' ? "\n2 STAT DISPROVEN" : '';
        $links[$childId][] = "1 FAMC @$xref@" . $pedi . $status;
    }
    $gedcom .= $events === '' ? '' : "\n" . str_replace('\\n', "\n", $events);
    $familyGedcom[$xref] = $gedcom;
}
foreach ($links as $xref => $personLinks) {
    $person($xref, "1 NAME $xref /Traversal/\n" . ($personal[$xref] ?? '') . "\n" . implode("\n", $personLinks));
}
foreach ($familyGedcom as $xref => $gedcom) {
    $records[$xref] = new PrivacyFamily($xref, $gedcom, null, $tree);
}
$root = $records['P'];
$ids = static fn (array $entries): array => array_map(
    static fn (IndividualFamily $entry): array => [$entry->getIndividual()->xref(), $entry->getFamily()?->xref()],
    $entries
);
$strict = new FamilyPartTraversalProbe($root, 'all');
$relaxed = new FamilyPartTraversalProbe($root, 'all', stepParentConcept: 'relaxed');
$check($ids($strict->inspect('findBioparentsIndividuals', $root)) === [['BF', 'FTBIRTH'], ['BM', 'FTBIRTH']],
    'Biological parents retain family role order');
$check($ids($strict->inspect('findSocialparentsIndividuals', $root)) === [['AF', 'FTSOCIAL'], ['AM', 'FTSOCIAL']],
    'Social parents remain separate from birth/sealing');
$check($ids($strict->inspect('findSealingparentsIndividuals', $root)) === [['SF', 'FTSEAL'], ['SM', 'FTSEAL']],
    'Sealing parents remain direct assignments');
$check($ids($strict->inspect('findFullsiblingsIndividuals', $root)) === [['FULL', 'FTBIRTH']],
    'Full siblings exclude self and disproven links');
$check($ids($strict->inspect('findHalfsiblingsIndividuals', $root)) === [['HALF', 'FTBIRTH'], ['STEPCHILD', 'FTBIRTH']],
    'Half siblings keep discovery order and the original reference family');
$check($ids($strict->inspect('findStepparentsIndividuals', $root)) === [['STEP', 'FTSTEP']],
    'Strict stepparents exclude partnerships ended before birth');
$check($ids($relaxed->inspect('findStepparentsIndividuals', $root))
    === [['OLD', 'FTOLD'], ['STEP', 'FTSTEP'], ['PATCH', 'FTPATCH']],
    'Relaxed stepparents include exactly one additional partner level');
$check($strict->inspect('partnerFamilyStartDate', $records['FTPATCH'])->minimumDate()->year() === 1995,
    'Engagement remains evidence of partnership start');
$oldPartner = new IndividualFamily($records['OLD'], $records['FTOLD']);
$check($strict->inspect('isExPartnerBeforeDate', new Date('1985'), $oldPartner),
    'Dated separation is compared against the role start');
$check(!$strict->inspect('isExPartnerBeforeDate', new Date(''), $oldPartner),
    'Unknown role date remains unknown');

// Compare complete group/entry data, including order, labels, reference families,
// sparse filter keys, private placeholders and counters, with a pre-refactoring snapshot.
$snapshot = [];
$parts = ['Parents', 'Siblings', 'Grandparents', 'Great_grandparents', 'Cousins', 'Ex_partners_of_parents'];
$cases = [
    ['none', 'strict', 'all'], ['none', 'strict', 'only_F'], ['none', 'strict', 'only_dead'],
    ['none', 'relaxed', 'all'], ['none', 'relaxed', 'only_F'], ['none', 'relaxed', 'only_dead'],
    ['admin', 'strict', 'all'], ['admin', 'strict', 'only_F'], ['admin', 'strict', 'only_dead'],
    ['admin', 'relaxed', 'all'], ['admin', 'relaxed', 'only_F'], ['admin', 'relaxed', 'only_dead'],
];
foreach ($cases as [$role, $concept, $filter]) {
    $tree->role = $role;
    $records['FTSOCIAL']->visible = false;
    foreach ($parts as $part) {
        $class = 'Hartenthaler\\Webtrees\\Module\\ExtendedFamily\\' . $part;
        $result = (new $class($root, $filter, stepParentConcept: $concept))->getEfpObject();
        $snapshot["$role/$concept/$filter/$part"] = $result;
    }
}
$tree->role = 'none';
$records['FTSOCIAL']->visible = true;
$normalize = static function (mixed $value) use (&$normalize): mixed {
    if ($value instanceof Individual || $value instanceof Family) {
        return ['record' => $value->xref()];
    }
    if (is_object($value)) {
        $value = get_object_vars($value);
    }
    return is_array($value) ? array_map($normalize, $value) : $value;
};
$snapshot = $normalize($snapshot);
if (isset($argv[2])) {
    $path = $argv[2];
    if (is_file($path)) {
        $check(json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) === $snapshot,
            'All 72 complete family-part results match the pre-refactoring snapshot');
    } else {
        file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    }
}
echo "$checks privacy and family-part traversal checks passed\n";
