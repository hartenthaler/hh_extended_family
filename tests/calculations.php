<?php

declare(strict_types=1);

// php tests/calculations.php /path/to/webtrees-with-vendor
require __DIR__ . '/privacy.php';
if (method_exists(Fisharebest\Webtrees\Factories\TimestampFactory::class, 'todayJulianDay')) {
    Fisharebest\Webtrees\Registry::timestampFactory(new class extends Fisharebest\Webtrees\Factories\TimestampFactory {
        public function __construct() {}
        public function todayJulianDay(?Fisharebest\Webtrees\Contracts\UserInterface $user = null): int
        {
            return gregoriantojd(12, 3, 2026);
        }
    });
} else {
    Fisharebest\Webtrees\Registry::timestampFactory(new class extends Fisharebest\Webtrees\Factories\TimestampFactory {
        public function now(
            ?Fisharebest\Webtrees\Contracts\UserInterface $user = null,
        ): Fisharebest\Webtrees\Contracts\TimestampInterface
        {
            return new Fisharebest\Webtrees\Timestamp(strtotime('2026-12-03 UTC'), 'UTC', 'en-US');
        }
    });
}

use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyConfig;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceDisplayConfig;

$makeCalculationConfig = static function (array $parts, bool $countChains = true): ExtendedFamilyConfig {
    $args = [];
    foreach ((new ReflectionClass(ExtendedFamilyConfig::class))->getConstructor()->getParameters() as $parameter) {
        $args[$parameter->getName()] = match ($parameter->getType()->getName()) {
            'bool' => false, 'array' => [], 'int' => 0, 'string' => '',
            PlaceDisplayConfig::class => new PlaceDisplayConfig(),
        };
    }
    $args['filterOptions'] = ['all', 'only_M', 'only_F', 'only_alive', 'only_dead'];
    $args['showSosaNumbers'] = true;
    $args['countPartnerChainsToTotal'] = $countChains;
    foreach ($parts as $part) {
        $args['shownFamilyParts'][$part] = (object) ['enabled' => true];
    }
    return new ExtendedFamilyConfig(...$args);
};

$father = $person('ICALCF', <<<'GEDCOM'
1 NAME Father /Calculation/
1 SEX M
1 BIRT
2 DATE 1900
1 DEAT
2 DATE 1980
1 FAMS @FCALCP@
GEDCOM);
$mother = $person('ICALCM', <<<'GEDCOM'
1 NAME Mother /Calculation/
1 SEX F
1 BIRT
2 DATE 1905
1 DEAT
2 DATE 1990
1 FAMS @FCALCP@
GEDCOM);
$calculationProband = $person('ICALC0', <<<'GEDCOM'
1 NAME Proband /Calculation/
1 SEX M
1 BIRT
2 DATE 1930
1 DEAT
2 DATE 2000
1 FAMC @FCALCP@
1 FAMS @FCALCC@
GEDCOM);
$calculationPartner = $person('ICALC1', <<<'GEDCOM'
1 NAME Partner /Calculation/
1 SEX F
1 BIRT
2 DATE 1935
1 DEAT
2 DATE 2010
1 FAMS @FCALCC@
GEDCOM);
$calculationSibling = $person('ICALCS', <<<'GEDCOM'
1 NAME Sibling /Calculation/
1 SEX F
1 BIRT
2 DATE 1932
1 DEAT
2 DATE 2005
1 FAMC @FCALCP@
GEDCOM);
$calculationChild = $person('ICALC2', <<<'GEDCOM'
1 NAME Child /Calculation/
1 SEX F
1 BIRT
2 DATE 1960
1 DEAT
2 DATE 2020
1 FAMC @FCALCC@
GEDCOM);
$records['FCALCP'] = new PrivacyFamily('FCALCP', <<<'GEDCOM'
0 @FCALCP@ FAM
1 HUSB @ICALCF@
1 WIFE @ICALCM@
1 CHIL @ICALC0@
1 CHIL @ICALCS@
1 MARR
2 DATE 1925
GEDCOM, null, $tree);
$records['FCALCC'] = new PrivacyFamily('FCALCC', <<<'GEDCOM'
0 @FCALCC@ FAM
1 HUSB @ICALC0@
1 WIFE @ICALC1@
1 CHIL @ICALC2@
1 MARR
2 DATE 1955
GEDCOM, null, $tree);

$calculationParts = ['parents', 'children', 'siblings', 'partners'];
$calculated = new ExtendedFamily($calculationProband, $makeCalculationConfig($calculationParts));
$all = $calculated->filters['all'];
$check($all->efp->summary->allCountUnique === 6, 'Summary counts unique members across family groups');
$check($all->efp->summary->degreeData['ICALC0']['degrees'] === [0], 'Proband remains Degree zero');
foreach (['ICALCF', 'ICALCM', 'ICALC1', 'ICALCS', 'ICALC2'] as $xref) {
    $check(in_array(1, $all->efp->summary->degreeData[$xref]['degrees'], true), 
        'Immediate relation has Degree one: ' . $xref);
}
$check($all->efp->parents->groups['Biological parents']->entries[0]->sosaLabels !== [],
    'SOSA labels attached to biological parents');
$check($all->efp->summary->lineageStatistics->ancestors !== null, 'Ancestor summary calculated');
$check($all->efp->summary->lineageStatistics->descendants !== null, 'Descendant summary calculated');
$check($all->efp->summary->familyRoleLoops->count() === 0, 'Simple family has no reported role loop');
$check($calculated->collectAllFamilies($all)->count() === 2, 'Public family collection API retained');

$paths = new Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\DegreePaths();
$graph = ['A' => ['B' => 'partner', 'C' => 'sibling'], 'B' => ['A' => 'partner', 'C' => 'child'],
    'C' => ['A' => 'sibling', 'B' => 'parent']];
$check($paths->degreePaths($graph, 'A', 'C') === [['A', 'C']], 'Degree paths exclude detours with a shortcut');
$check($paths->degreeShortestDistances($graph, 'A') === ['A' => 0, 'B' => 1, 'C' => 1],
    'Degree breadth-first search preserved');
$loopSearch = new Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRoleLoopSearch();
$loopGraph = ['adjacency' => []];
$edges = [];
$cycleEdges = [['A', 'B', 'spouse'], ['B', 'C', 'descent'], ['C', 'D', 'descent'], ['D', 'A', 'descent']];
foreach ($cycleEdges as $id => [$a, $b, $type]) {
    $edge = ['id' => (string) $id, 'a' => $a, 'b' => $b, 'type' => $type];
    $edges[] = $edge;
    $loopGraph['adjacency'][$a][] = $edge;
    $loopGraph['adjacency'][$b][] = $edge;
}
$loopPath = $loopSearch->shortestReportableFamilyRoleLoopPath($loopGraph, $edges[0]);
$check($loopPath['nodes'] === ['B', 'C', 'D', 'A'], 'Reportable role loop follows the alternate descent path');
$check($loopSearch->canonicalFamilyRoleLoopKey(['A', 'B', 'C', 'D', 'A'])
    === $loopSearch->canonicalFamilyRoleLoopKey(['C', 'B', 'A', 'D', 'C']),
    'Loop identity ignores starting point and direction');
echo "$checks privacy and calculation checks passed\n";
