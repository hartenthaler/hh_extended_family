<?php

declare(strict_types=1);

// php tests/disproven-parentage.php /path/to/webtrees-with-vendor
// Fictional records only; no database or browser/load test.
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\BiologicalFamilyLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\DegreeGraph;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\DisprovenParentage;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\FamilyRecords;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\VisibleBiologicalParents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Dna\AncestorPaths;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\ChildFamilyLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\SummaryTextPresenter;

$tree->role = 'none';
$parent = $person('I361P', "1 NAME Parent /Status/\n1 FAMS @F361@");
$otherParent = $person('I361M', "1 NAME Mother /Status/\n1 FAMS @F361@");
$rejected = $person('I361D', "1 NAME Rejected /Link/\n1 FAMC @F361@\n2 PEDI birth\n2 STAT disproven");
$challenged = $person('I361C', "1 NAME Challenged /Link/\n1 FAMC @F361@\n2 PEDI birth\n2 STAT challenged");
$lower = $person('I361L', "1 NAME Lowercase /Birth/\n1 FAMC @F361@\n2 PEDI birth");
$hidden = $person('I361H', "1 NAME Hidden /Link/\n1 FAMC @F361@\n2 STAT disproven\n2 RESN confidential");
$rejectedSocial = $person('I361S', "1 NAME Rejected /Adoption/\n1 FAMC @F361@\n2 PEDI adopted\n2 STAT DISPROVEN");
$records['F361'] = new PrivacyFamily('F361', "0 @F361@ FAM\n1 HUSB @I361P@\n1 WIFE @I361M@"
    . "\n1 CHIL @I361D@\n1 CHIL @I361C@\n1 CHIL @I361L@\n1 CHIL @I361H@\n1 CHIL @I361S@", null, $tree);
$family = $records['F361'];
$check(ChildFamilyLinks::pedigreeType($rejected, $family) === null,
    'Visible DISPROVEN excludes a biological assignment');
$check(ChildFamilyLinks::pedigreeType($rejectedSocial, $family) === null,
    'Visible DISPROVEN also excludes a social assignment');
$check(ChildFamilyLinks::pedigreeType($lower, $family) === 'BIRTH',
    'PEDI is compared case-insensitively without depending on import normalization');
$check(ChildFamilyLinks::pedigreeType($hidden, $family) === 'BIRTH',
    'An invisible FAMC/STAT does not disclose rejection through changed membership');
$links = new BiologicalFamilyLinks();
$check($links->biologicalParents($rejected) === [] && $links->biologicalParents($rejectedSocial) === [],
    'Rejected links supply no lineage parents');
$check(isset($links->biologicalParents($challenged)['I361P']), 'CHALLENGED remains a genealogical assignment');
$check((new VisibleBiologicalParents())->parents($rejected) === [], 'Rejected link is not positive biological evidence');
$check(count((new AncestorPaths())->from($rejected)) === 1, 'DNA paths do not traverse a rejected link');

$config = $makeCalculationConfig(['parents', 'children', 'siblings', 'grandparents', 'grandchildren', 'cousins']);
$memberIds = static fn (ExtendedFamily $result): array => array_map(
    static fn ($person): string => $person->xref(), iterator_to_array($result->collectAllIndividuals($result->filters['all'])));
$fromParent = new ExtendedFamily($parent, $config);
$check(!in_array('I361D', $memberIds($fromParent), true) && !in_array('I361S', $memberIds($fromParent), true),
    'Rejected biological/social children are not members through that family');
$check(in_array('I361C', $memberIds($fromParent), true) && in_array('I361L', $memberIds($fromParent), true),
    'Challenged and lowercase birth assignments remain members');
$check(in_array('I361H', $memberIds($fromParent), true), 'Hidden rejection retains normal core child navigation');
$challengedEntry = array_values(array_filter($fromParent->filters['all']->efp->children
    ->groups['Biological children']->entries,
    static fn ($entry): bool => $entry->individual->xref() === 'I361C'))[0];
$check(in_array('Linkage challenged', $challengedEntry->labels, true), 'CHALLENGED keeps its family-specific label');
$fromChild = new ExtendedFamily($rejected, $config);
$check($memberIds($fromChild) === ['I361D'], 'Rejected child remains the proband without acquiring parents/siblings');
$check(count($fromChild->filters['all']->efp->summary->disprovenParentage) === 1,
    'Proband alone still receives a summary notice');
$check(count($fromParent->filters['all']->efp->summary->disprovenParentage) === 2,
    'Included parents receive notices for their excluded children');

$notices = new DisprovenParentage();
$check(count($notices->links([$parent, $otherParent, $rejected, $parent])) === 2,
    'Both sides and repeated encounters do not duplicate notices');
$check($notices->links([$lower]) === [], 'An unrelated sibling does not trigger a notice about another child');
$check($notices->links([$hidden]) === [], 'Hidden rejection produces no summary notice');
$duplicate = $person('I361DUP', "1 NAME Duplicate /Link/\n1 FAMC @F361@\n2 PEDI BIRTH"
    . "\n1 FAMC @F361@\n2 STAT Disproven");
$check(ChildFamilyLinks::pedigreeType($duplicate, $family) === null,
    'A duplicate unqualified FAMC cannot override a visible rejection');
$uncountedView = (object) ['efp' => (object) ['godparents_witnesses' => (object) ['groups' => [
    (object) ['entries' => [(object) ['associatedIndividual' => $rejected]]],
]]]];
$collector = new FamilyRecords($fromParent->proband, $config);
$check($collector->collectAllIndividuals($uncountedView)->count() === 1
    && $collector->collectDisplayedIndividuals($uncountedView)->count() === 2,
    'Notices can include displayed associations without changing the existing member count');
$family->visible = false;
$check($notices->links([$rejected]) === [], 'Hidden family produces no summary notice');
$family->visible = true;

// The same person remains a member when independently connected as a partner.
$rejected = $person('I361D', "1 NAME Rejected /Link/\n1 FAMC @F361@\n2 STAT disproven\n1 FAMS @F361ALT@");
$parent = $person('I361P', "1 NAME Parent /Status/\n1 FAMS @F361@\n1 FAMS @F361ALT@");
$records['F361ALT'] = new PrivacyFamily('F361ALT',
    "0 @F361ALT@ FAM\n1 HUSB @I361P@\n1 WIFE @I361D@", null, $tree);
$alternative = new ExtendedFamily($parent, $makeCalculationConfig(['children', 'partners']));
$check(in_array('I361D', $memberIds($alternative), true), 'Independent partner relationship retains the person');
$check(count($alternative->filters['all']->efp->summary->disprovenParentage) === 2,
    'Independent membership does not suppress or multiply the rejection notice');
$graphPeople = ['I361P' => $parent, 'I361M' => $otherParent, 'I361D' => $rejected, 'I361L' => $lower];
$graph = (new DegreeGraph())->degreeGraph($graphPeople, $graphPeople);
$check(($graph['I361P']['I361D'] ?? null) === 'partner', 'Valid partner edge is not overwritten by rejected descent');
$check(!isset($graph['I361D']['I361M']) && !isset($graph['I361D']['I361L']),
    'Rejected link creates neither parent nor sibling Degree edges');

$summaryContext = (object) ['config' => $alternative->config, 'proband' => $alternative->proband];
$sentences = (new SummaryTextPresenter())->sentences($summaryContext, $alternative->filters['all'], null);
$noticeText = implode(' ', array_filter($sentences, static fn (string $text): bool => str_contains($text, 'is disproven')));
$check(str_contains(strip_tags($noticeText), 'Rejected Link') && str_contains($noticeText, '/record/F361/'),
    'Summary describes visible names without alleging a general lack of relationship');

// Even when exclusions leave only the proband, both real templates must show the notice.
\Fisharebest\Webtrees\View::registerNamespace('_hh361_', __DIR__ . '/../resources/views/');
$fromChild->config->showSummary = true;
$variables = ['extfam_obj' => $fromChild, 'filterObj' => $fromChild->filters['all'],
    'individual' => $fromChild->proband->indi, 'module' => '_hh361_', 'filterOption' => 'all',
    'title' => 'Summary fixture', 'extended_family_css' => '/fixture.css', 'clippings_cart_action' => ''];
foreach (['tab.phtml', 'print.phtml'] as $template) {
    $html = $render($template, $variables);
    $check(str_contains($html, 'is disproven') && str_contains($html, 'hh-extended-family-summary-block'),
        'The real ' . $template . ' renders a notice when no relatives remain');
}
$fromChild->config->showSummary = false;
foreach (['tab.phtml', 'print.phtml'] as $template) {
    $html = $render($template, $variables);
    $check(str_contains($html, 'is disproven') && str_contains($html, 'hh-extended-family-parentage-notices'),
        'The real ' . $template . ' retains a standalone notice with the summary disabled');
    $check(!str_contains($html, 'hh-extended-family-summary-block')
        && !str_contains($html, 'The extended family has only'),
        'The standalone notice does not enable the normal summary in ' . $template);
}

// A rejected first family must not label a later, valid parent group as rejected.
$realFather = $person('I361RF', "1 NAME Correct /Father/\n1 FAMS @F361REAL@");
$realMother = $person('I361RM', "1 NAME Correct /Mother/\n1 FAMS @F361REAL@");
$mixedChild = $person('I361MIX', "1 NAME Mixed /Parents/\n1 FAMC @F361@\n2 STAT disproven"
    . "\n1 FAMC @F361REAL@\n2 PEDI birth\n1 ASSO @I361L@\n2 RELA twin");
$records['F361REAL'] = new PrivacyFamily('F361REAL',
    "0 @F361REAL@ FAM\n1 HUSB @I361RF@\n1 WIFE @I361RM@\n1 CHIL @I361MIX@", null, $tree);
$mixed = new ExtendedFamily($mixedChild, $makeCalculationConfig(['parents']));
$mixed->config->showLabels = true;
$mixedFilter = $mixed->filters['all'];
$check(!in_array('Linkage disproven', $mixed->proband->labels, true)
    && in_array('Twin', $mixed->proband->labels, true),
    'Global proband labels retain person-level information without a first-family STAT');
$parentIds = array_map(static fn ($entry): string => $entry->individual->xref(),
    $mixedFilter->efp->parents->groups['Biological parents']->entries);
$check($parentIds === ['I361RF', 'I361RM'], 'Only the valid parent family supplies displayed parents');
$header = $render('partials/family-part-summary.phtml', ['extfam_obj' => $mixed,
    'filterObj' => $mixedFilter, 'filterOption' => 'all', 'propName' => 'parents', 'summaryName' => 'Mixed']);
$check(!str_contains($header, 'Linkage disproven') && str_contains($header, 'Twin')
    && str_contains($header, 'Sosa 1'), 'Actual parent header has no misleading STAT but keeps twin/SOSA labels');
$check(count($mixedFilter->efp->summary->disprovenParentage) === 1,
    'The genuine rejected assignment is still explained once in the summary');

// CHALLENGED must also be visible when viewing the child rather than a parent.
$questionable = new ExtendedFamily($challenged, $makeCalculationConfig(['parents']));
$questionable->config->showLabels = true;
$questionableParents = $questionable->filters['all']->efp->parents->groups['Biological parents']->entries;
$check(count($questionableParents) === 2, 'Challenged parents remain included');
foreach ($questionableParents as $entry) {
    $check(in_array('Linkage challenged', $entry->labels, true),
        'Each parent carries the status of the proband-to-family assignment');
}
foreach ($mixedFilter->efp->parents->groups['Biological parents']->entries as $entry) {
    $check(!in_array('Linkage challenged', $entry->labels, true)
        && !in_array('Linkage disproven', $entry->labels, true),
        'Correct parents do not inherit status from another parent family');
}
$check(\Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels::generateFamilyLinkageStatusLabel(
    $hidden, $family) === '', 'Protected parentage status supplies no reciprocal parent label');
$parentBox = $render('partials/person-box.phtml', ['extfam_obj' => $questionable,
    'entry' => $questionableParents[0], 'indi' => $questionableParents[0]->individual,
    'i' => 1, 'propName' => 'parents']);
$check(str_contains($parentBox, 'Linkage challenged'), 'The real parent box renders the reciprocal status label');
echo "Targeted disproven-parentage checks passed\n";
