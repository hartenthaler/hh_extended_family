<?php

declare(strict_types=1);

// php tests/association-table.php /path/to/webtrees-with-vendor [output-html]
require __DIR__ . '/privacy.php';

use Fisharebest\Webtrees\View;
use Hartenthaler\Webtrees\Module\ExtendedFamily\AssociatedPersonEntry;

$alpha = $person('ISORTA', '1 NAME Alpha /Example/');
$zeta = $person('ISORTZ', '1 NAME Zeta /Example/');
$privateTarget = $person('ISORTP', '1 NAME Secret /Hidden/');
$privateTarget->visible = false;
$sortFamily = $records['FSORT'] = new PrivacyFamily('FSORT', "0 @FSORT@ FAM\n1 HUSB @ISORTA@", null, $tree);
$entries = [
    new AssociatedPersonEntry($zeta, '', 'Godparent', 'Confirmation', $alpha, null, 'ASSO'),
    new AssociatedPersonEntry(null, 'Beta Named', 'Witness', 'Baptism', null, $sortFamily, '_WITN'),
    new AssociatedPersonEntry($alpha, '', 'Sponsor', 'Marriage', $zeta, null, 'ASSO'),
    new AssociatedPersonEntry($privateTarget, '', 'Landlord', 'Record', $privateTarget, null, 'ASSO'),
];
$variables = [
    'extfam_obj' => (object) ['config' => (object) ['showRelationshipToProband' => false]],
    'filterObj' => (object) ['efp' => (object) ['godparents_witnesses' => (object) [
        'groups' => [(object) ['groupName' => 'Linked persons', 'entries' => $entries]],
    ]]],
    'propName' => 'godparents_witnesses',
];
$partial = 'partials/family-part-renderers/godparents-witnesses.phtml';
$html = $render($partial, $variables);
$secondTable = $render($partial, $variables);
$javascript = View::stack('javascript');
$check(substr_count($html, '<th scope="col">') === 4, 'All four columns retain labelled column headers');
$check(str_contains($html, '"targets":"_all"') && str_contains($html, '"orderable":true'),
    'All table columns support ordering');
$check(str_contains($html, '"orderSequence":["asc","desc"]') && str_contains($html, "data-order='[]'"),
    'Both sort directions are enabled without changing the initial order');
$check(str_contains($html, 'data-paging="false"') && str_contains($html, 'data-searching="false"'),
    'Sorting does not introduce pagination or a separate search field');
$check(!str_contains($html, 'Secret') && !str_contains($html, 'ISORTP'),
    'Private target names and identifiers do not enter the table or sort attributes');
$check(substr_count($javascript, 'new DataTable(table)') === 1,
    'Multiple filter tables share one initialization script');
if (isset($argv[2])) {
    file_put_contents($argv[2], '<!doctype html><html lang="en"><head><meta charset="utf-8"></head><body>'
        . $html . '<div hidden>' . $secondTable . '</div><div id="dynamic"></div>'
        . $javascript . '</body></html>');
}
echo "$checks privacy and sortable association-table checks passed\n";
