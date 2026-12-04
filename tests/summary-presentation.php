<?php

declare(strict_types=1);

// php tests/summary-presentation.php /path/to/webtrees-with-vendor
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyRoleLoop;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyRoleLoopSummary;
use Hartenthaler\Webtrees\Module\ExtendedFamily\LineageImplexSummary;
use Hartenthaler\Webtrees\Module\ExtendedFamily\OldestIndividuals;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\LineageTablePresenter;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\SummaryTextPresenter;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\SummaryValueFormatter;
use Hartenthaler\Webtrees\Module\ExtendedFamily\RepeatedLineagePerson;

$formatter = new SummaryValueFormatter();
$table = new LineageTablePresenter($formatter);
$text = new SummaryTextPresenter($formatter);
$lineage = $all->efp->summary->lineageStatistics;
$rows = $table->rows($lineage);
$check(array_column($rows, 0) === [1, 0, -1], 'Table runs from ancestors through self to descendants');
$check($table->coveredGenerationCount($rows) === 3, 'Generation span includes self');
$check($table->rows(null) === [] && $table->coveredGenerationCount([]) === null,
    'Absent direct-line data produces neither rows nor a generation span');
$descendantsOnly = clone $lineage;
$descendantsOnly->ancestors = null;
$check(array_column($table->rows($descendantsOnly), 0) === [0, -1],
    'Descendant-only table retains its self row');
$check(array_keys($table->columns(['total', 'unknown', 'relation'])) === ['relation', 'total'],
    'Selected columns retain their defined order and ignore unknown settings');
$check($table->columns([]) === [] && count($table->columns()) === 9,
    'Empty selection differs from the default columns');
$check($formatter->formatStatValue(null) === '-' && $formatter->formatStatValue(0) === '0',
    'Missing values remain distinct from zero');
$check($formatter->formatGeneration(2) === '+2' && $formatter->formatGeneration(-2) === '-2',
    'Generation signs are preserved');
$tieA = new OldestIndividuals(90, [$father, $mother]);
$tieB = new OldestIndividuals(90, [$mother, $father]);
$check($formatter->sameOldestPeople($tieA, $tieB), 'Oldest-person ties ignore record order');
$check(!$formatter->sameOldestPeople($tieA, new OldestIndividuals(89, [$father, $mother])),
    'Different ages are not treated as the same oldest result');
$repeat = new RepeatedLineagePerson($father, 2, [1, 2]);
$implexText = $formatter->formatImplexPeople([$repeat, $repeat, $repeat, $repeat]);
$check(substr_count($implexText, 'positions') === 3 && str_contains($implexText, '1 more'),
    'Implex preview shows three linked entries and the remaining count');

$model = clone $calculated;
$model->config = clone $calculated->config;
$model->config->showSummaryStatistics = true;
$model->config->showEmptyBlock = '1';
$model->config->countPartnerChainsToTotal = false;
$filter = clone $all;
$filter->efp = clone $all->efp;
$filter->efp->summary = clone $all->efp->summary;
$summary = $filter->efp->summary;
$summary->lineageStatistics = clone $lineage;
$summary->lineageStatistics->implex = new LineageImplexSummary([$repeat], [$repeat], true, true, true);
$summary->lineageStatistics->combined = clone $lineage->combined;
$summary->lineageStatistics->combined->oldest = $tieA;
$summary->lineageStatistics->combined->oldestMale = $tieB;
$summary->lineageStatistics->combined->oldestFemale = null;
$summary->familyRoleLoops = new FamilyRoleLoopSummary([new FamilyRoleLoop([], 1, 2, [])]);
$filter->efp->partner_chains = (object) ['counts' => (object) ['allCount' => 3]];
$summary->summaryMessageEmptyBlocks = ['parents', 'children'];
$sentences = implode(' ', $text->sentences($model, $filter, 3));
$check(str_contains($sentences, 'additional members of the partner network are not counted'),
    'Excluded partner chains are explained');
$check(str_contains($sentences, 'One family role loop was detected'), 'Loop count uses the singular sentence');
$check(str_contains($sentences, 'Ancestor implex:') && str_contains($sentences, 'Descendant implex:'),
    'Both implex directions appear');
$check(!str_contains($sentences, 'Oldest person:') && str_contains($sentences, 'Oldest male person:'),
    'Matching oldest-person ties do not produce duplicate sentences');
$check(str_contains($sentences, ', and no '), 'Several empty parts produce the combined sentence');
$model->config->showSummaryStatistics = false;
$summary->summaryMessageEmptyBlocks = ['parents'];
$withoutStats = implode(' ', $text->sentences($model, $filter, null));
$check(!str_contains($withoutStats, 'implex:') && !str_contains($withoutStats, 'Oldest male'),
    'Disabled statistics hide their narrative details');
$check(!str_contains($withoutStats, ', and no ') && str_contains($withoutStats, ' has no '),
    'A single empty family part uses the single-part sentence');
$father->visible = false;
$protected = $formatter->formatOldest(new OldestIndividuals(90, [$father]));
$check(!str_contains($protected, 'Father') && !str_contains($protected, 'href='),
    'Oldest-person formatting retains privacy-aware record links');
$father->visible = true;

echo "$checks privacy, calculation and summary-presentation checks passed\n";
