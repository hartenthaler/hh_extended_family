<?php

declare(strict_types=1);

// Small GEDCOM fixture only; no import into a real database and no load test.
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\RelationshipCoefficients;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Grandnephews_nieces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Nephews_and_nieces;

$gedcom = str_replace("\r\n", "\n", file_get_contents(__DIR__ . '/fixtures/relationship-coefficients-synthetic.ged'));
foreach (preg_split('/(?=^0 @)/m', $gedcom) as $block) {
    if (!preg_match('/^0 @([^@]+)@ (INDI|FAM)\n/', $block, $match)) {
        continue;
    }
    $class = $match[2] === 'INDI' ? PrivacyIndividual::class : PrivacyFamily::class;
    $record = new $class($match[1], rtrim($block), null, $tree);
    // The fixture controls record visibility only; facts are still checked by the real core.
    $record->visible = !str_contains($block, "\n1 RESN confidential");
    $records[$match[1]] = $record;
}
$cases = json_decode(file_get_contents(__DIR__ . '/fixtures/relationship-coefficients-cases.json'), true,
    flags: JSON_THROW_ON_ERROR);
foreach ($cases as $case) {
    $tree->role = $case['role'];
    $service = new RelationshipCoefficients($records[$case['proband']], [$records[$case['person']]]);
    $result = $service->between($records[$case['person']]);
    $check($result->status === $case['status'], $case['title'] . ': expected status ' . $case['status']);
    if ($case['relationship'] !== null) {
        $check($result->relationship !== null && abs($result->relationship - $case['relationship']) < 1e-12,
            $case['title'] . ': independently specified coefficient');
    } else {
        $check($result->relationship === null, $case['title'] . ': no misleading partial coefficient');
    }
}
$tree->role = 'none';
$members = static function (object $part, string $group): array {
    return array_map(static fn ($entry) => $entry->individual->xref(), $part->groups[$group]->entries ?? []);
};
$nephews = (new Nephews_and_nieces($records['RPRO'], 'all', 0))->getEfpObject();
$check(in_array('RON', $members($nephews, Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING), true),
    'Own biological nephew is in the siblings group and has r=25%');
$check(in_array('RN', $members($nephews, Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING_PARTNER), true),
    'Distantly blood-related partner nephew is in the partners-siblings group and has r=0.09765625%');
$grandnephews = (new Grandnephews_nieces($records['RPRO'], 'all', 0))->getEfpObject();
$check(in_array('ROGN', $members($grandnephews, Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_SIBLING), true),
    'Own biological grandnephew is in the siblings line and has r=12.5%');
$check(in_array('RGN', $members($grandnephews, Grandnephews_nieces::GROUP_GRANDNEPHEW_NIECES_CHILD_SIBLING_PARTNER), true),
    'Partner grandnephew is in the partners-siblings line and has r=0.048828125%');
echo count($cases) . " synthetic GEDCOM references and four real subgroup checks passed.\n";
