<?php

declare(strict_types=1);

// php tests/partner-network-branches.php <webtrees-root>
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Partner_chains;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\FamilyPartSummaryPresenter;

$network = [
    'INP' => ['Proband', ['FNPB', 'FNPE', 'FNPG']],
    'INB' => ['Branch B', ['FNPB', 'FNBC', 'FNBD']],
    'INC' => ['End C', ['FNBC']],
    'IND' => ['End D', ['FNBD']],
    'INE' => ['Branch E', ['FNPE', 'FNEF']],
    'INF' => ['End F', ['FNEF']],
    'ING' => ['Short End', ['FNPG']],
];
foreach ($network as $xref => [$name, $families]) {
    $facts = "1 NAME $name /Network/\n1 SEX M";
    foreach ($families as $familyXref) {
        $facts .= "\n1 FAMS @$familyXref@";
    }
    $person($xref, $facts);
}
foreach (['FNPB' => ['INP', 'INB'], 'FNBC' => ['INB', 'INC'], 'FNBD' => ['INB', 'IND'],
    'FNPE' => ['INP', 'INE'], 'FNEF' => ['INE', 'INF'], 'FNPG' => ['INP', 'ING']] as $xref => [$a, $b]) {
    $records[$xref] = new PrivacyFamily($xref, "0 @$xref@ FAM\n1 HUSB @$a@\n1 WIFE @$b@", null, $tree);
}
$part = (new Partner_chains($records['INP'], 'all', 0))->getEfpObject();
$check($part->chains->chainsCount === 4 && $part->chains->longestChainCount === 3,
    'Branch length counts people including the proband');
$ends = array_map(static fn ($path) => $path[array_key_last($path)]->getXref(), $part->chains->longestChains);
sort($ends);
$check($ends === ['INC', 'IND', 'INF'], 'All tied leaves, including shared-prefix branches, are retained');
$presenter = new FamilyPartSummaryPresenter();
$context = (object) ['proband' => (object) ['indi' => $records['INP']]];
$filter = (object) ['efp' => (object) ['partner_chains' => $part]];
$text = implode(' ', $presenter->summaryLines($context, $filter, 'all', 'partner_chains', 'Proband'));
$check(str_contains($text, 'End C') && str_contains($text, 'End D') && str_contains($text, 'End F'),
    'Summary names all equally long endpoints');
$check(!str_contains($text, 'Short End') && str_contains($text, 'each consist of 3 persons'),
    'Shorter branches are not highlighted');
$tree->preferences['SHOW_PRIVATE_RELATIONSHIPS'] = '1';
$records['IND']->visible = false;
$privatePart = (new Partner_chains($records['INP'], 'all', 0))->getEfpObject();
$filter->efp->partner_chains = $privatePart;
$text = implode(' ', $presenter->summaryLines($context, $filter, 'all', 'partner_chains', 'Proband'));
$check(!str_contains($text, 'End D') && str_contains($text, 'End C') && str_contains($text, 'End F'),
    'An equally long protected endpoint does not expose its name');
$records['IND']->visible = true;
$filtered = (new Partner_chains($records['INP'], 'only_M', 0))->getEfpObject();
$check(count($filtered->chains->longestChains) === 3, 'Filter preserves tied path structure');
$filter->efp->partner_chains = $part;
$text = implode(' ', $presenter->summaryLines($context, $filter, 'only_F', 'partner_chains', 'Proband'));
$check(!str_contains($text, 'End C') && !str_contains($text, 'End D') && !str_contains($text, 'End F'),
    'Filtered summary does not name excluded endpoints');
echo "$checks privacy, calculation and partner-network branch checks passed\n";
