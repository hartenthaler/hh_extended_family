<?php

declare(strict_types=1);

// php -d extension=pdo_sqlite tests/dna-support.php <webtrees-root> [browser-fixture.json]
require __DIR__ . '/family-events.php';

use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Session;
use Fisharebest\Webtrees\User;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Dna\AutosomalMatchReader;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Dna\AncestorPaths;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Dna\DnaSupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartRegistry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\DnaSupportBadge;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\DnaSupportExplanation;

class DnaFixtureUser extends User
{
    public function __construct() {}
    public function id(): int { return 42; }
    public function getPreference(string $setting_name, string $default = ''): string { return $default; }
}
$user = new DnaFixtureUser();
Registry::cache()->array()->remember('user-42', static fn () => $user);
Session::put('wt_user', 42);
$tree->role = 'access';
$check(!class_exists('Dna4Webtrees\\Dna\\DnaReader'), 'No dna4webtrees dependency is installed');
$pdo->exec('CREATE TABLE individuals (i_id TEXT, i_file INTEGER, i_gedcom TEXT)');
$dnaFamily = static function (string $xref, array $parents, array $children) use (&$records, $tree): void {
    $gedcom = "0 @$xref@ FAM";
    foreach ($parents as $index => $parent) {
        $gedcom .= "\n1 " . ($index === 0 ? 'HUSB' : 'WIFE') . ' @' . $parent . '@';
    }
    foreach ($children as $child) {
        $gedcom .= "\n1 CHIL @$child@";
    }
    $records[$xref] = new PrivacyFamily($xref, $gedcom, null, $tree);
};
$ancestor = $person('IDA', '1 NAME Ancestor /DNA/');
$ego = $person('IDEGO', "1 NAME Proband /DNA/\n1 FAMC @FDA@\n1 FACT 200\n2 TYPE DNA Match\n2 _ASSO @IDM1@\n3 RELA DNA\n1 FACT 210\n2 TYPE DNA Match\n2 _ASSO @IDM2@\n3 RELA DNA");
$b = $person('IDB', "1 NAME Branch B /DNA/\n1 FAMC @FDA@");
$c = $person('IDC', "1 NAME Branch C /DNA/\n1 FAMC @FDB@");
$m1 = $person('IDM1', "1 NAME Match One /DNA/\n1 FAMC @FDC@\n1 ASSO @IDEGO@\n2 RELA DNA\n2 NOTE Chromosome,Start,End,cM\n3 CONT 1,100,1000000,200");
$d = $person('IDD', "1 NAME Branch D /DNA/\n1 FAMC @FDA@");
$e = $person('IDE', "1 NAME Branch E /DNA/\n1 FAMC @FDD@");
$m2 = $person('IDM2', "1 NAME Match Two /DNA/\n1 FAMC @FDE@");
$dnaFamily('FDA', ['IDA'], ['IDEGO', 'IDB', 'IDD']);
$dnaFamily('FDB', ['IDB'], ['IDC']);
$dnaFamily('FDC', ['IDC'], ['IDM1']);
$dnaFamily('FDD', ['IDD'], ['IDE']);
$dnaFamily('FDE', ['IDE'], ['IDM2']);
$insert = $pdo->prepare('INSERT INTO individuals VALUES (?, ?, ?)');
foreach ([$ego, $m1, $m2] as $dnaPerson) {
    $insert->execute([$dnaPerson->xref(), $tree->id(), $dnaPerson->gedcom()]);
}
$reader = new AutosomalMatchReader();
$check($reader->hasTest($ego), 'A recorded autosomal match documents testing without an EVEN test record');
$check(count($reader->matches($ego)) === 2, 'Outgoing/incoming duplicates count once per match person');
$check(count($reader->matches($m2)) === 1, 'An incoming-only match is found');
$distantAncestor = $person('IDDISTANTROOT', '1 NAME Distant ancestor /DNA/');
$distantEndpoints = [];
$distantFather = null;
foreach (['PROBAND' => 6, 'MATCH' => 7] as $branch => $depth) {
    $parentXref = $distantAncestor->xref();
    for ($generation = $depth - 1; $generation >= 0; --$generation) {
        $xref = 'IDDISTANT' . $branch . $generation;
        $familyXref = 'FDDISTANT' . $branch . $generation;
        $dna = $branch === 'MATCH' && $generation === 0
            ? "\n1 ASSO @IDDISTANTPROBAND0@\n2 RELA DNA\n2 NOTE ### Gemeinsame DNA"
                . "\n3 CONT |Chromosom |Anfangsposition |Endposition |Anfangs-RSID |End RSID |Größe |SNPs|"
                . "\n3 CONT |:-----------------:|------------------:|-------------:|---------------:|"
                . "----------:|--------------:|----:|"
                . "\n3 CONT |11|32805169|72657722|rs198264|rs6592502|30.7|17280"
            : '';
        $child = $person($xref, "1 NAME $branch $generation /DNA/\n1 FAMC @$familyXref@" . $dna);
        $dnaFamily($familyXref, [$parentXref], [$xref]);
        if ($branch === 'MATCH' && $generation === 1) {
            $distantFather = $child;
        }
        $parentXref = $xref;
    }
    $distantEndpoints[$branch] = $child;
}
$distantMatch = $distantEndpoints['MATCH'];
$insert->execute([$distantMatch->xref(), $tree->id(), $distantMatch->gedcom()]);
$distantAnalysis = new DnaSupport($distantEndpoints['PROBAND']);
$distantSupport = $distantAnalysis->forPerson($distantFather);
$check($distantSupport !== null && $distantSupport['level'] === 3
    && count($distantSupport['rows'][0]['paths'][0]) === 14,
    'Proximity to the match endpoint qualifies its father despite a distant proband');
$distantRootReport = $distantAnalysis->forPerson($distantAncestor);
$check($distantRootReport['level'] === 1 && $distantRootReport['assessment']['distantMatches'] === 1,
    'A person distant from both test endpoints remains at light level');
$rootExplanation = implode(' ', DnaSupportExplanation::paragraphs($distantRootReport['assessment']));
$check(str_contains($rootExplanation, 'more than three parent-child steps from both test persons'),
    'The explanation identifies distance from both endpoints as the reason for light');

$maternalRoot = $person('IDMATROOT', '1 NAME Maternal ancestor /DNA/');
$mother = $person('IDMOTHER', "1 NAME Mother /DNA/\n1 FAMC @FDMATROOT@");
$father = $person('IDFATHER', '1 NAME Father /DNA/');
$child = $person('IDCHILD', "1 NAME Child /DNA/\n1 FAMC @FDMATPARENTS@");
$dnaFamily('FDMATROOT', [$maternalRoot->xref()], [$mother->xref()]);
$dnaFamily('FDMATPARENTS', [$father->xref(), $mother->xref()], [$child->xref()]);
foreach ([5, 6, 9, 12, 12] as $branch => $distance) {
    $parentXref = $maternalRoot->xref();
    for ($step = 1; $step < $distance; ++$step) {
        $xref = 'IDMAT' . $branch . 'S' . $step;
        $familyXref = 'FDMAT' . $branch . 'S' . $step;
        $matchFact = $step === $distance - 1
            ? "\n1 FACT 30\n2 TYPE DNA Match\n2 _ASSO @IDCHILD@" : '';
        $match = $person($xref, "1 NAME Match $branch $step /DNA/\n1 FAMC @$familyXref@" . $matchFact);
        $dnaFamily($familyXref, [$parentXref], [$xref]);
        $parentXref = $xref;
    }
    $insert->execute([$match->xref(), $tree->id(), $match->gedcom()]);
}
$maternalSupport = new DnaSupport($child);
$untestedMotherSupport = new DnaSupport($mother);
$childReport = $untestedMotherSupport->forPerson($child);
$check($childReport !== null && count($childReport['rows']) === 5,
    'An untested proband finds matches between other people when their paths pass through her');
$check(($untestedMotherSupport->forPerson($father)) === null,
    'An unrelated parent is not marked by a match path through the mother');
$indirectHtml = $render('modals/dna-support.phtml', [
    'proband' => $mother, 'person' => $child, 'report' => $childReport,
]);
$check(str_contains($indirectHtml, 'Autosomal match between')
    && str_contains($indirectHtml, 'first test person') && str_contains($indirectHtml, 'second test person'),
    'Indirect evidence names both actual test people and their distances');
$motherReport = $maternalSupport->forPerson($mother);
$check($motherReport['level'] === 3 && $motherReport['assessment']['qualifiedMatches'] === 5
    && $motherReport['assessment']['groups'] === 5,
    'Mother one step from proband reaches dark with five distinct distant matches');
$check(array_map(static fn ($row) => $row['distances'][0], $motherReport['rows'])
    === [[1, 5], [1, 6], [1, 9], [1, 12], [1, 12]],
    'Regression fixture retains the reported distances to the maternal matches');
$check($maternalSupport->forPerson($father) === null, 'No paternal paths means no support for the father');
$motherHtml = $render('modals/dna-support.phtml', [
    'proband' => $child, 'person' => $mother, 'report' => $motherReport,
]);
$check(str_contains($motherHtml, 'Qualifying matches: 5. Qualifying match groups: 5.')
    && str_contains($motherHtml, 'Dark: a close path is included in every found path for at least one match.'),
    'The actual dialog explains why the mother reaches dark');
$top = $person('IDLIMITTOP', '1 NAME Upper ancestor /DNA/');
$middle = $person('IDLIMITMID', "1 NAME Middle ancestor /DNA/\n1 FAMC @FDLIMITTOP@");
$limitEgo = $person('IDLIMITEGO', "1 NAME Limited proband /DNA/\n1 FAMC @FDLIMITMID@"
    . "\n1 FACT 40\n2 TYPE DNA Match\n2 _ASSO @IDLIMITMATCH@");
$limitMatch = $person('IDLIMITMATCH', "1 NAME Limited match /DNA/\n1 FAMC @FDLIMITMID@");
$dnaFamily('FDLIMITTOP', [$top->xref()], [$middle->xref()]);
$dnaFamily('FDLIMITMID', [$middle->xref()], [$limitEgo->xref(), $limitMatch->xref()]);
$boundedReport = (new DnaSupport($limitEgo, paths: new AncestorPaths(maxDepth: 1)))->forPerson($middle);
$check($boundedReport['level'] === 3 && $boundedReport['assessment']['incompletePaths']
    && $boundedReport['limited'], 'A close mandatory path remains dark when the search is incomplete');
$great = $person('IDCOUPLEGREAT', '1 NAME Great ancestor /DNA/');
$coupleFather = $person('IDCOUPLEFATHER', "1 NAME Common father /DNA/\n1 FAMC @FDCOUPLEGREAT@");
$coupleMother = $person('IDCOUPLEMOTHER', '1 NAME Common mother /DNA/');
$grandfather = $person('IDCOUPLEGRANDFATHER', "1 NAME Grandfather /DNA/\n1 FAMC @FDCOUPLE@");
$sibling = $person('IDCOUPLESIBLING', "1 NAME Sibling /DNA/\n1 FAMC @FDCOUPLE@");
$parent = $person('IDCOUPLEPARENT', "1 NAME Parent /DNA/\n1 FAMC @FDCOUPLEGRAND@");
$cousinParent = $person('IDCOUPLECOUSINPARENT', "1 NAME Cousin parent /DNA/\n1 FAMC @FDCOUPLESIB@");
$tested = $person('IDCOUPLETESTED', "1 NAME Tested /DNA/\n1 FAMC @FDCOUPLEPARENT@\n1 FACT 40\n2 TYPE DNA Match\n2 _ASSO @IDCOUPLEMATCH@");
$coupleMatch = $person('IDCOUPLEMATCH', "1 NAME Match /DNA/\n1 FAMC @FDCOUPLECOUSIN@");
$dnaFamily('FDCOUPLEGREAT', [$great->xref()], [$coupleFather->xref()]);
$dnaFamily('FDCOUPLE', [$coupleFather->xref(), $coupleMother->xref()], [$grandfather->xref(), $sibling->xref()]);
$dnaFamily('FDCOUPLEGRAND', [$grandfather->xref()], [$parent->xref()]);
$dnaFamily('FDCOUPLESIB', [$sibling->xref()], [$cousinParent->xref()]);
$dnaFamily('FDCOUPLEPARENT', [$parent->xref()], [$tested->xref()]);
$dnaFamily('FDCOUPLECOUSIN', [$cousinParent->xref()], [$coupleMatch->xref()]);
$insert->execute([$tested->xref(), $tree->id(), $tested->gedcom()]);
$coupleReport = (new DnaSupport($tested, paths: new AncestorPaths(maxDepth: 3)))->forPerson($grandfather);
$check($coupleReport['limited'] && $coupleReport['level'] === 3
    && $coupleReport['rows'][0]['alternatives'] === 2 && count($coupleReport['rows'][0]['paths']) === 2,
    'Two paths through a common ancestral couple both support a close grandfather despite a search limit');
$markdown = "1 ASSO @IDEGO@\n2 RELA DNA\n2 NOTE ### Gemeinsame DNA"
    . "\n3 CONT |Chromosom |Anfangsposition |Endposition |Anfangs-RSID |End RSID |Größe |SNPs|"
    . "\n3 CONT |:---:|---:|---:|---:|---:|---:|---:|"
    . "\n3 CONT |11|32805169|72657722|rs198264|rs6592502|30.7|17280";
foreach ([
    'RSID columns before cM' => [$markdown, true],
    'decimal comma in Markdown' => [str_replace('30.7', '30,7', $markdown), true],
    'X-only Markdown' => [str_replace('|11|', '|X|', $markdown), false],
    'zero cM despite positive SNP count' => [str_replace('30.7', '0', $markdown), false],
    'reversed segment' => [str_replace('72657722', '100', $markdown), false],
    'missing cM header' => [str_replace('Größe', 'Unknown', $markdown), false],
    'private Markdown evidence' => [$markdown . "\n2 RESN confidential", false],
    'reordered English header' => ["1 ASSO @IDEGO@\n2 RELA DNA\n2 NOTE |cM|End|Chromosome|Start|"
        . "\n3 CONT |30.7|72657722|11|32805169|", true],
] as $case => [$facts, $expected]) {
    $sample = $person('IDFORMAT', "1 NAME Format /DNA/\n" . $facts);
    $check($reader->hasTest($sample) === $expected, 'Segment format: ' . $case);
}
$support = new DnaSupport($ego);
$check($support->eligible(), 'Member with visible autosomal evidence is eligible');
$check((new DnaSupport($m1))->forPerson($ancestor) !== null,
    'A proband with ASSO/NOTE only works without EVEN, FACT or dna4webtrees');
$report = $support->forPerson($ancestor);
$check($report !== null && $report['level'] === 3 && count($report['rows']) === 2,
    'Two separated match groups support the common intermediate ancestor');
$check($support->forPerson($b)['level'] === 3, 'A close mandatory path gives strong support');
$check($support->forPerson($m1)['level'] === 3, 'The match endpoint itself meets the one-endpoint proximity criterion');
$unmatched = $person('IDNONE', "1 NAME Unmatched /DNA/\n1 EVEN Autosomal\n2 TYPE DNA Test");
$check($support->forPerson($unmatched) === null, 'Test presence without a match creates no support');
$check((new DnaSupport($unmatched))->forPerson($ancestor) === null, 'An isolated test supports no other people');
$ym = $person('IDY', "1 NAME Y /DNA/\n1 EVEN Y-DNA\n2 TYPE DNA Test\n1 FACT R-U106\n2 TYPE Y-DNA Haplogroup");
$check(!$reader->hasTest($ym), 'Y-DNA and a haplogroup are not autosomal tests');
$x = $person('IDX', "1 NAME X /DNA/\n1 ASSO @IDEGO@\n2 RELA DNA\n2 NOTE Chromosome,Start,End,cM\n3 CONT X,100,1000000,80");
$check(!$reader->hasTest($x), 'An X-only segment is not autosomal evidence');
$note = $records['NDNA'] = new PrivacyNote('NDNA',
    "0 @NDNA@ NOTE ### Gemeinsame DNA\n1 CONT |Chromosom|Anfangsposition|Endposition|Anfangs-RSID|End RSID|Größe|SNPs|"
    . "\n1 CONT |11|32805169|72657722|rs198264|rs6592502|30.7|17280", null, $tree);
$shared = $person('IDNOTE', "1 NAME Shared note /DNA/\n1 ASSO @IDEGO@\n2 RELA DNA\n2 NOTE @NDNA@");
$check($reader->hasTest($shared), 'ASSO supports a visible linked NOTE as well as an inline NOTE');
$note->visible = false;
$check(!$reader->hasTest($shared), 'A restricted shared NOTE supplies no evidence');
$note->visible = true;
$tree->role = 'none';
$check(!$support->eligible() && $support->forPerson($ancestor) === null, 'Visitor cannot reuse a member result');
$check(!DnaSupport::permitted($ego, $user), 'A signed-in tree visitor is ineligible');
$tree->role = 'access';
$b->visible = false;
$reduced = (new DnaSupport($ego))->forPerson($ancestor);
$check(count($reduced['rows']) === 1 && $reduced['level'] === 3, 'Hidden intermediate people do not contribute strength');
$b->visible = true;
$m1->visible = false;
$check(count((new DnaSupport($ego))->forPerson($ancestor)['rows']) === 1, 'A hidden match endpoint is excluded');
$m1->visible = true;
$protected = $person('IDPROT', "1 NAME Protected /DNA/\n1 FACT 200\n2 TYPE DNA Match\n2 _ASSO @IDM1@\n2 RESN confidential");
$check(!$reader->hasTest($protected) && (new DnaSupport($protected))->forPerson($m1) === null,
    'Protected match facts do not establish eligibility or support');
$protectedLink = $person('IDPRIVATEASSO', "1 NAME Hidden link /DNA/\n1 FACT 200\n2 TYPE DNA Match\n2 _ASSO @IDM1@\n3 RESN confidential");
$check(!$reader->hasTest($protectedLink), 'A restricted nested match link cannot establish DNA evidence');
$eventsModule->setPreference('show_family_events', '0');
$eventsModule->setPreference('show_blood_relationships', '0');
foreach (FamilyPartRegistry::listFamilyParts() as $part) {
    $eventsModule->setPreference('status-' . $part, $part === 'parents' ? 'on' : '0');
}
$eventsModule->setPreference('show_summary', '1');
$eventsModule->setPreference('show_summary_statistics', '1');
$model = $eventsModule->getExtendedFamily($ego);
$check($model->displaysIndividual('IDA') && !$model->displaysIndividual('IDM1'),
    'Match endpoints outside the displayed extended family remain outside membership');
$icon = DnaSupportBadge::render($ancestor, $model, 'events-fixture');
$check(str_contains($icon, '<svg') && str_contains($icon, 'data-dna-level="3"'), 'Real model renders the graded helix');
$check(str_contains(DnaSupportBadge::render($ancestor, $model, 'events-fixture', 'partners'), 'exception'),
    'DNA icon also explains exceptions to the generalized family-part heading');
$req = $eventRequest->withAttribute('user', $user)->withQueryParams(['proband' => 'IDEGO', 'xref' => 'IDA']);
$dialog = (string) $eventsModule->getDnaSupportAction($req)->getBody();
$check(str_contains($dialog, 'Match One') && str_contains($dialog, 'Match Two') && str_contains($dialog, 'Branch B'),
    'Dialog explains visible match endpoints and full paths outside the extended family');
$check(str_contains($dialog, 'not a probability') && !str_contains($dialog, '%'), 'No probability is displayed');
$m3 = $person('IDM3', "1 NAME Related match /DNA/\n1 FAMC @FDC@\n1 FACT 190\n2 TYPE DNA Match\n2 _ASSO @IDEGO@");
$dnaFamily('FDC', ['IDC'], ['IDM1', 'IDM3']);
$insert->execute([$m3->xref(), $tree->id(), $m3->gedcom()]);
$relatedReport = (new DnaSupport($ego))->forPerson($c);
$check(count($relatedReport['rows']) === 2 && $relatedReport['level'] === 3 && $relatedReport['assessment']['groups'] === 1,
    'Related match endpoints remain one group while a close mandatory path gives strong support');
$check(str_contains(implode(' ', DnaSupportExplanation::paragraphs($relatedReport['assessment'])),
    'a close path is included in every found path'), 'The strong explanation describes close paths');
$alt = $person('IDALT', "1 NAME Alternative /DNA/\n1 FAMC @FDA@\n1 FACT 180\n2 TYPE DNA Match\n2 _ASSO @IDM3@");
$m3 = $person('IDM3', "1 NAME Related match /DNA/\n1 FAMC @FDALT@");
$dnaFamily('FDA', ['IDA'], ['IDEGO', 'IDB', 'IDD', 'IDALT']);
// Two biological paths through one parental family; two competing FAMC families
// would instead mean unresolved parentage and correctly provide no DNA support.
$dnaFamily('FDC', ['IDC'], ['IDM1']);
$dnaFamily('FDALT', ['IDC', 'IDD'], ['IDM3']);
$alternativeReport = (new DnaSupport($alt))->forPerson($b);
$check($alternativeReport['level'] === 2 && count($alternativeReport['rows']) === 1
    && $alternativeReport['rows'][0]['alternatives'] > count($alternativeReport['rows'][0]['paths']),
    'Alternative ancestry paths for one match do not inflate support for a possible intermediate');
$check(str_contains(implode(' ', DnaSupportExplanation::paragraphs($alternativeReport['assessment'])),
    'alternative paths that bypass this person'), 'The explanation identifies alternative bypass paths');
$cycle = $person('IDCYCLE', "1 NAME Cycle /DNA/\n1 FAMC @FDCYCLE@");
$dnaFamily('FDCYCLE', ['IDCYCLE'], ['IDCYCLE']);
$paths = new AncestorPaths(maxDepth: 1);
$paths->from($ego);
$paths->from($m1);
$check($paths->limited, 'Traversal depth is bounded and explicitly marked incomplete');
$check(($paths->limits['depth'] ?? null) === 1, 'Report identifies the configured generation limit');
$limitedHtml = $render('modals/dna-support.phtml', [
    'proband' => $ego, 'person' => $ancestor,
    'report' => [...$report, 'limited' => true, 'limits' => $paths->limits],
]);
$check(str_contains($limitedHtml, 'at most 1 generations') && str_contains($limitedHtml, 'may be missing'),
    'Dialog explains the actual boundary and its effect');
$messages = Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\DnaSearchLimits::descriptions([
    'matches' => 200, 'connections_per_match' => 256,
]);
$check(count($messages) === 2 && str_contains($messages[0], '200') && str_contains($messages[1], '256'),
    'Different reached limits remain distinguishable');
$cyclicPaths = new AncestorPaths();
$check(count($cyclicPaths->from($cycle)) === 1, 'An invalid cycle cannot expand indefinitely');
$accessRow->access_level = 0;
try {
    $eventsModule->getDnaSupportAction($req);
    throw new RuntimeException('Restricted module opened DNA details');
} catch (Throwable $ex) {
    $check($ex instanceof $deniedClass, 'DNA endpoint respects module access');
}
$accessRow->access_level = 2;
foreach (['IDM1', 'IDNONE'] as $notDisplayed) {
    try {
        $eventsModule->getDnaSupportAction($req->withQueryParams(['proband' => 'IDEGO', 'xref' => $notDisplayed]));
        throw new RuntimeException('Unexpected DNA details for a nonmember');
    } catch (Throwable $ex) {
        $check($ex instanceof $deniedClass, 'Only displayed-family people can open details');
    }
}
$tree->role = 'none';
try {
    $eventsModule->getDnaSupportAction($req);
    throw new RuntimeException('Visitor opened DNA details');
} catch (Throwable $ex) {
    $check($ex instanceof $deniedClass, 'Direct DNA endpoint denies visitors');
}
$tree->role = 'access';
$eventsModule->setPreference('show_blood_relationships', '1');
$check($eventsModule->getExtendedFamily($ego)->dnaSupport === null,
    'Without a saved DNA option the old shared setting remains effective');
$eventsModule->setPreference('show_dna_support', '0');
$dnaOnly = $eventsModule->getExtendedFamily($ego);
$check($dnaOnly->bloodRelationships === null && $dnaOnly->dnaSupport !== null,
    'DNA support can be enabled independently of genealogical labels');
$check(str_contains(DnaSupportBadge::render($ancestor, $dnaOnly, 'events-fixture'), '<svg'),
    'DNA-only configuration renders the helix');
$dnaOnlyDialog = (string) $eventsModule->getDnaSupportAction($req)->getBody();
$check(str_contains($dnaOnlyDialog, 'Match One'), 'DNA-only configuration permits authorized detail requests');
$eventsModule->setPreference('show_blood_relationships', '0');
$eventsModule->setPreference('show_dna_support', '1');
$genealogyOnly = $eventsModule->getExtendedFamily($ego);
$check($genealogyOnly->bloodRelationships !== null && $genealogyOnly->dnaSupport === null,
    'Genealogical labels remain enabled when DNA support is disabled');
$check(DnaSupportBadge::render($ancestor, $genealogyOnly, 'events-fixture') === '',
    'Disabled DNA option suppresses the helix');
$validateSettings = new ReflectionMethod($eventsModule, 'validatedAdminParameters');
foreach (['0', '1'] as $setting) {
    $params = $validateSettings->invoke($eventsModule, $req->withParsedBody(['show_dna_support' => $setting]));
    $check($params['show_dna_support'] === $setting, 'The settings form accepts the separate DNA choice: ' . $setting);
}
try {
    $eventsModule->getDnaSupportAction($req);
    throw new RuntimeException('Disabled feature opened DNA details');
} catch (Throwable $ex) {
    $check($ex instanceof $deniedClass, 'Direct endpoint respects the administrator setting');
}
Registry::cache()->array()->forget('all-modules');
Registry::cache()->array()->remember('all-modules', static fn () => new $moduleCollection([
    $eventsModule, new Fisharebest\Webtrees\Module\LanguageEnglishUnitedStates(),
    new Fisharebest\Webtrees\Module\LanguageGerman(),
]));
Fisharebest\Webtrees\I18N::init('de');
$germanMother = $render('modals/dna-support.phtml', [
    'proband' => $child, 'person' => $mother, 'report' => $motherReport,
]);
$check(str_contains($germanMother, 'Daraus gebildete Match-Gruppen: 5.')
    && str_contains($germanMother, 'Dunkel: Bei mindestens einem Match')
    && str_contains($germanMother, 'mindestens einer der beiden Testpersonen'),
    'German dialog translates both the new proximity rule and the actual assessment');
Fisharebest\Webtrees\I18N::init('en-US');
if (isset($argv[2])) {
    file_put_contents($argv[2], json_encode(['icon' => $icon, 'dialog' => $dialog, 'modal' => view('modals/ajax')],
        JSON_THROW_ON_ERROR));
}
echo "$checks privacy, calculation, family-event and DNA-support checks passed\n";
