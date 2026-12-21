<?php

declare(strict_types=1);

// php tests/pedigree-coefficients.php -- no webtrees installation or database required.
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\PedigreeCoefficientGraph;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\PedigreeCoefficientResult;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\PedigreeCoefficients;

foreach (['PedigreeCoefficientGraph', 'PedigreeCoefficientResult', 'PedigreeMemoryBudget', 'PedigreeCoefficients'] as $class) {
    require_once __DIR__ . '/../src/Calculation/' . $class . '.php';
}
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    ++$checks;
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$near = static fn (?float $actual, float $expected): bool => $actual !== null && abs($actual - $expected) < 1e-12;
$row = static fn (?string $f = null, ?string $m = null): array => ['father' => $f, 'mother' => $m];
$pedigree = [
    'p' => $row(), 'q' => $row(), 'w' => $row(), 'z' => $row(),
    'u' => $row('p', 'q'), 'v' => $row('p', 'q'),
    't' => $row('u', 'w'), 's' => $row('v', 'z'), 's2' => $row('v', 'z'),
    'i' => $row('t', 's'), 'j' => $row('t', 's2'), 'one' => $row('p'),
];
$service = new PedigreeCoefficients(new PedigreeCoefficientGraph(array_reverse($pedigree, true)));
foreach ([
    ['u', 'p', 0.25, 0.5], ['u', 'v', 0.25, 0.5], ['t', 's', 0.0625, 0.125],
    ['v', 't', 0.125, 0.25], ['one', 'u', 0.125, 0.25],
    ['i', 'j', 0.21875, 0.4375 / 1.0625],
    ['i', 's', 0.28125, 0.5625 / sqrt(1.0625)],
    ['i', 's2', 0.15625, 0.3125 / sqrt(1.0625)],
    ['i', 'p', 0.125, 0.25 / sqrt(1.0625)],
    ['p', 'w', 0.0, 0.0], ['i', 'i', 0.53125, 1.0],
] as [$a, $b, $phi, $r]) {
    $result = $service->between($a, $b);
    $check($result->status === 'complete' && $near($result->kinship, $phi)
        && $near($result->relationship, $r), $a . '–' . $b . ': known reference value');
    $reverse = $service->between($b, $a);
    $check($near($reverse->relationship, $r), 'Symmetric query with shared memo');
}
$check($near($service->between('i', 'j')->inbreedingProband, 0.0625)
    && $near($service->between('i', 'j')->inbreedingPerson, 0.0625), 'Both endpoint F values retained');
$double = $pedigree + [
    'h1' => $row(), 'h2' => $row(), 'c' => $row('h1', 'h2'), 'd' => $row('h1', 'h2'),
    'x' => $row('u', 'c'), 'y' => $row('v', 'd'),
];
$doubleService = new PedigreeCoefficients(new PedigreeCoefficientGraph($double));
$check($near($doubleService->between('x', 'y')->relationship, 0.25), 'Double first cousins');

// Independent small tabular numerator-relationship matrix, no production pair recursion.
$tabular = static function (array $parents): array {
    $matrix = array_fill(0, count($parents), array_fill(0, count($parents), 0.0));
    foreach ($parents as $i => [$father, $mother]) {
        for ($j = 0; $j < $i; ++$j) {
            $matrix[$i][$j] = $matrix[$j][$i] =
                (($father === null ? 0 : $matrix[$father][$j])
                + ($mother === null ? 0 : $matrix[$mother][$j])) / 2;
        }
        $matrix[$i][$i] = 1 + ($father === null || $mother === null ? 0 : $matrix[$father][$mother] / 2);
    }
    return $matrix;
};
$parents = [[null, null], [null, null], [null, null], [null, null],
    [2, 0], [0, 2], [1, 4], [1, 3], [1, 7], [8, 4], [1, 9], [1, 2]];
$missing = $parents;
$missing[8][1] = null;
$toGraph = static function (array $parents) use ($row): PedigreeCoefficientGraph {
    $rows = [];
    foreach ($parents as $i => [$f, $m]) {
        $rows['n' . $i] = $row($f === null ? null : 'n' . $f, $m === null ? null : 'n' . $m);
    }
    return new PedigreeCoefficientGraph(array_reverse($rows, true));
};
foreach ([$missing, $parents] as $input) {
    $matrix = $tabular($input);
    $actual = new PedigreeCoefficients($toGraph($input));
    foreach ($matrix as $a => $values) {
        foreach ($values as $b => $value) {
            $result = $actual->between('n' . $a, 'n' . $b);
            $check($near($result->kinship, $value / 2), 'Independent tabular phi reference');
            $check($near($result->relationship, $value / sqrt($matrix[$a][$a] * $matrix[$b][$b])),
                'Independent tabular normalisation reference');
        }
    }
}
$before = (new PedigreeCoefficients($toGraph($missing)))->between('n10', 'n0');
$after = (new PedigreeCoefficients($toGraph($parents)))->between('n10', 'n0');
$check($near($before->kinship, 0.0625) && $near($after->kinship, 0.0625)
    && $after->relationship < $before->relationship, 'Normalised r is not monotone when adding ancestry');

$bad = $pedigree + ['cycle1' => $row('cycle2'), 'cycle2' => $row('cycle1'), 'desc' => $row('cycle1')];
$cyclic = new PedigreeCoefficients(new PedigreeCoefficientGraph($bad));
foreach (['cycle1', 'cycle2', 'desc'] as $xref) {
    $check($cyclic->between($xref, 'p')->status === 'cyclic_parentage', 'Cycle and descendants unavailable');
}
$check($cyclic->between('u', 'p')->status === 'complete', 'Unrelated acyclic component still calculable');
$ambiguous = new PedigreeCoefficients(new PedigreeCoefficientGraph($pedigree, ['u']));
foreach (['u', 't', 'i', 'j'] as $xref) {
    $result = $ambiguous->between($xref, 'p');
    $check($result->status === 'incomplete_parentage' && $result->relationship === null,
        'Ambiguity propagates to descendants without a false zero');
}
$check($ambiguous->between('s', 'p')->status === 'complete', 'Ambiguity isolated to dependent ancestry');
$check($service->between('absent', 'p')->status === 'unknown_person', 'Unknown is not zero');
$reuse = new PedigreeCoefficients(new PedigreeCoefficientGraph($pedigree), maxPairs: 4);
$check($reuse->between('p', 'w')->status === 'complete', 'Small completed result fits before budget exhaustion');
$check($reuse->between('i', 'j')->status === 'pair_limit', 'Later expensive query is interrupted');
$check($reuse->between('w', 'p')->status === 'complete', 'Previously completed result remains usable after exhaustion');
foreach ([
    new PedigreeCoefficients(new PedigreeCoefficientGraph($pedigree), maxPairs: 1),
    new PedigreeCoefficients(new PedigreeCoefficientGraph($pedigree), maxSeconds: 1e-12),
    new PedigreeCoefficients(new PedigreeCoefficientGraph($pedigree), maxAdditionalBytes: 1),
] as $limited) {
    $result = $limited->between('i', 'j');
    $check(in_array($result->status, ['pair_limit', 'time_limit', 'memory_limit'], true)
        && $result->relationship === null && $result->kinship === null, 'Work limit never returns partial numbers');
}
try {
    new PedigreeCoefficientGraph(['child' => $row('absent')]);
    throw new RuntimeException('An unresolved parent must not silently become a founder.');
} catch (InvalidArgumentException) {
    $check(true, 'All non-null references must be explicitly present in the authorised graph');
}
echo $checks . " targeted pedigree-coefficient checks passed.\n";
