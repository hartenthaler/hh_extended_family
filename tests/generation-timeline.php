<?php

declare(strict_types=1);

require __DIR__ . '/privacy.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\GenerationTimeline;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyConfig;

$builder = new GenerationTimeline();
$line = static fn (array $people): array => [[1, (object) ['relation' => 'parents', 'individuals' => $people]]];
$older = $person('ITL1', "1 NAME First /Fixture/\n1 BIRT\n2 DATE 1900\n1 DEAT\n2 DATE 1980");
$younger = $person('ITL2', "1 NAME Second /Fixture/\n1 BIRT\n2 DATE 1920\n1 DEAT\n2 DATE 2000");
$result = $builder->build($line([$older, $younger, $older]), 2026);
$row = $result['rows'][0];
$check([$row['start'], $row['end'], $row['medianBirth'], $row['medianDeath']] === [1900, 2000, 1910.0, 1990.0], 'Overall ranges and even medians use unique people');
$recent = $person('ITL3', "1 NAME Recent /Fixture/\n1 BIRT\n2 DATE 1980");
$check($builder->build($line([$older, $recent]), 2026)['rows'][0]['end'] === 2026, 'Incomplete recent generation extends to current year');
$ancient = $person('ITL4', "1 NAME Old /Fixture/\n1 BIRT\n2 DATE 1800");
$check($builder->build($line([$ancient]), 2026)['rows'][0]['end'] === null, 'Old generation with no deaths does not invent an end');
$edge = $person('ITL5', "1 NAME Boundary /Fixture/\n1 BIRT\n2 DATE 1916");
$check($builder->build($line([$edge]), 2026)['rows'][0]['end'] === 2026, '110-year boundary includes current year');
$edge->visible = false;
$check($builder->build($line([$edge]), 2026)['rows'] === [], 'Private individuals do not contribute years');
$restricted = $person('ITL6', "1 NAME Masked /Fixture/\n1 BIRT\n2 DATE 1980\n2 RESN confidential\n1 DEAT\n2 DATE 2000");
$check($builder->build($line([$restricted]), 2026)['rows'] === [], 'Hidden birth does not contribute to range');
$restrictedDeath = $person('ITL7', "1 NAME Masked /Fixture/\n1 BIRT\n2 DATE 1800\n1 DEAT\n2 DATE 1880\n2 RESN confidential");
$check($builder->build($line([$restrictedDeath]), 2026)['rows'][0]['medianDeath'] === null, 'Hidden death does not contribute to median');
$html = $render('partials/generation-timeline.phtml', ['lineageRows' => $line([$older, $younger]), 'formatGeneration' => static fn (int $g): string => '+' . $g, 'formatRelation' => static fn (string $r): string => 'Parents']);
$check(str_contains($html, 'hh-generation-timeline-range') && str_contains($html, 'hh-generation-timeline-median'), 'Actual renderer includes overall and median bars');
$check(!str_contains($html, 'First') && !str_contains($html, 'ITL1'), 'Chart does not expose names or record identifiers');
$check((new ReflectionClass(ExtendedFamilyConfig::class))->getConstructor()->getParameters()[31]->getName() === 'showGenerationTimeline', 'Timeline preference is appended without changing existing constructor argument positions');
$check((new ReflectionClass(ExtendedFamilyConfig::class))->getConstructor()->getParameters()[31]->getDefaultValue() === true, 'Timeline is enabled by default');

$summary = (object) [
    'summaryMessageEmptyBlocks' => [], 'allCountUnique' => 1, 'allCount' => 0, 'degrees' => [],
    'statistics' => (object) ['dateRange' => (object) ['show' => false], 'living' => (object) ['show' => false], 'sex' => (object) ['show' => false]],
    'lineageStatistics' => (object) ['ancestors' => (object) ['rows' => [(object) ['generation' => 1, 'relation' => 'self', 'individuals' => [$older, $younger]]]], 'descendants' => null],
];
$config = (object) ['countPartnerChainsToTotal' => true, 'summaryLineageColumns' => [], 'showSummaryStatistics' => true, 'showEmptyBlock' => 0, 'showDegreeTable' => false];
$summaryVars = ['extfam_obj' => (object) ['config' => $config, 'proband' => (object) ['niceName' => (object) ['name' => 'Fixture', 'forFamilyOf' => 'Fixture']]], 'filterObj' => (object) ['efp' => (object) ['summary' => $summary]]];
foreach ([true, false] as $enabled) {
    $config->showGenerationTimeline = $enabled;
    $html = $render('partials/summary.phtml', $summaryVars);
    $check(str_contains($html, '<figure class="hh-generation-timeline">') === $enabled, 'Saved runtime flag controls chart visibility in actual summary');
    $check(str_contains($html, 'hh-extended-family-lineage-statistics'), 'Chart flag does not hide the summary table');
    if ($enabled) {
        $check(strpos($html, '</table>') < strpos($html, '<figure class="hh-generation-timeline">'), 'Timeline follows the summary table');
        $check(!str_contains($html, '110 years'), 'Chart legend only explains gray and blue');
    }
}
unset($config->showGenerationTimeline);
$check(str_contains($render('partials/summary.phtml', $summaryVars), '<figure class="hh-generation-timeline">'), 'Existing installations without a stored flag show the timeline');
$config->showSummaryStatistics = false;
$check(!str_contains($render('partials/summary.phtml', $summaryVars), '<figure class="hh-generation-timeline">'), 'Disabling summary statistics also hides the timeline');
echo "$checks privacy and generation-timeline checks passed\n";
