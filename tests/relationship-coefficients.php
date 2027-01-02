<?php

declare(strict_types=1);

// Small synthetic records only: php -d extension=pdo_sqlite tests/relationship-coefficients.php <webtrees-root>
require __DIR__ . '/calculations.php';

use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\CoefficientAncestry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\RelationshipCoefficients;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\VisibleBiologicalParents;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\CoefficientFormatter;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RelationshipCoefficientBadge;

$tree->role = 'none';
$father = $person('COF', "1 NAME Father /Coefficient/\n1 SEX X\n1 FAMS @COFAM@");
$mother = $person('COM', "1 NAME Mother /Coefficient/\n1 SEX M\n1 FAMS @COFAM@");
$resolver = new VisibleBiologicalParents();
$family = static function (string $xref, string $gedcom) use (&$records, $tree): void {
    $records[$xref] = new PrivacyFamily($xref, '0 @' . $xref . "@ FAM\n" . $gedcom, null, $tree);
};
$family('COFAM', "1 HUSB @COF@\n1 WIFE @COM@\n1 CHIL @COC@\n2 _FREL Adopted\n2 _MREL Natural");
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n2 PEDI adopted");
$parents = $resolver->resolve($child);
$check($parents['father'] === null && $parents['mother'] === $mother,
    'Parent-specific adoption retains the biological mother; roles do not depend on SEX');
$service = new RelationshipCoefficients($child, [$father, $mother]);
$check(abs($service->between($mother)->relationship - 0.5) < 1e-12
    && $service->between($father)->relationship === 0.0, 'Half of a mixed couple remains a biological parent');
$report = $service->report($mother);
$check(count($report['paths']) === 1 && abs($report['paths'][0]['contribution'] - 0.25) < 1e-12,
    'On-demand path contribution agrees with independently computed kinship');

$family('COFAM', "1 HUSB @COF@\n1 WIFE @COM@\n1 CHIL @COC@");
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n1 ADOP\n2 FAMC @COFAM@\n3 ADOP HUSB");
$check($resolver->parents($child) === ['COM' => $mother], 'HUSB-only ADOP preserves default birth for other parent');
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n2 PEDI adopted"
    . "\n1 ADOP\n2 FAMC @COFAM@\n3 ADOP HUSB");
$check($resolver->parents($child) === [], 'Couple-level adopted plus HUSB does not invent a biological mother');
foreach (['challenged', 'disproven'] as $status) {
    $child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n2 STAT " . $status);
    $data = $resolver->resolve($child);
    $check($data['father'] === null && $data['mother'] === null && $data['notes'] === [$status],
        'Contested link excluded before positive parent-specific assumptions');
}
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n2 RESN confidential");
$check($resolver->parents($child) === [], 'Private FAMC supplies neither parent');
$tree->role = 'admin';
$check(count($resolver->parents($child)) === 2, 'Manager gets only the evidence available at their own access level');
$tree->role = 'none';
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n1 ADOP\n2 FAMC @COFAM@"
    . "\n3 ADOP HUSB\n2 RESN confidential");
$check($resolver->parents($child) === [], 'Confidential adoption cannot be replaced by a birth assumption');
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n1 ADOP\n2 FAMC @COFAM@\n3 ADOP BOTH");
$child->facts(['ADOP'])->first()->setPendingAddition();
$check(count($resolver->parents($child)) === 2, 'Unaccepted adoption does not replace accepted birth links');

$second = $person('COF2', "1 NAME Other father /Coefficient/");
$family('COFAM2', "1 HUSB @COF2@\n1 WIFE @COM@\n1 CHIL @COC@");
$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@\n1 FAMC @COFAM2@");
$resolved = $resolver->resolve($child);
$check($resolved['father'] === null && $resolved['mother'] === $mother && $resolved['ambiguous'],
    'Several fathers are ambiguous while the repeated same mother is deduplicated');
$ambiguous = new RelationshipCoefficients($child, [$mother]);
$check($ambiguous->between($mother)->status === 'incomplete_parentage', 'Ambiguous ancestry never yields a precise percentage');

$child = $person('COC', "1 NAME Child /Coefficient/\n1 FAMC @COFAM@");
$mother->visible = false;
$private = new RelationshipCoefficients($child, [$father, $mother]);
$check($private->between($mother)->status === 'unknown_person', 'Hidden endpoint has no coefficient');
$check($private->between($father)->relationship === 0.5, 'Visible parent still contributes without hidden counterpart');
$mother->visible = true;
$closure = new CoefficientAncestry([$child], maxPeople: 1);
$check(($closure->unavailable['COC'] ?? '') === 'ancestry_limit', 'Incomplete closure is explicitly marked, never treated as complete founders');

// Real ExtendedFamily configuration and person-box render path, all six option combinations.
$context = null;
foreach ([false, true] as $showLabels) {
    foreach (['never', 'different', 'always'] as $displayMode) {
        $showCoefficients = $displayMode !== 'never';
        $config = $makeCalculationConfig(['parents']);
        $config->showBloodRelationships = $showLabels;
        $config->showRelationshipCoefficients = $showCoefficients;
        $config->relationshipCoefficientDisplay = $displayMode;
        $config->familyPartParameters = \Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartRegistry::getFamilyPartParameters();
        $context = new ExtendedFamily($child, $config);
        $check(($context->relationshipCoefficients !== null) === $showCoefficients
            && ($context->bloodRelationships !== null) === $showLabels,
            'Independent administrator options construct only the requested services');
        $variables = ['extfam_obj' => $context, 'indi' => $mother, 'propName' => 'parents', 'i' => 1,
            'entry' => (object) ['labels' => [], 'sosaLabels' => [], 'degrees' => []]];
        $html = $render('partials/person-box.phtml', $variables);
        $check(str_contains($html, 'hh-relationship-coefficient') === $showCoefficients
            && str_contains($html, 'hh-blood-relationship') === $showLabels,
            'Actual person box respects independent coefficient and blood-label options');
    }
}
$check(str_contains(CoefficientFormatter::percentage(0.125), '12.5')
    && str_contains(CoefficientFormatter::percentage(0.000488), '0.0488')
    && str_starts_with(CoefficientFormatter::percentage(0.000001), '<'), 'Three significant digits and lower display threshold');

$context->config->relationshipCoefficientDisplay = 'different';
$context->config->showParameters = true;
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'parents') === '',
    'Conditional mode omits a value equal to the visible family-part reference');
$context->config->relationshipCoefficientDisplay = 'always';
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'parents') !== '',
    'Always mode retains a matching value');
$context->config->relationshipCoefficientDisplay = 'different';
$context->config->showParameters = false;
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'parents') !== '',
    'No visible family-part label makes conditional equivalent to always');
$context->config->showParameters = true;
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'godparents_witnesses') !== ''
    && RelationshipCoefficientBadge::render($mother, $context, '', 'unknown_part') !== '',
    'No family-part reference for association or unknown parts: retain value');
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'partners') !== '',
    'Positive coefficient differs from the general no-blood-relationship label');
$context->config->familyPartParameters['parents']['relationshipCoefficient'] = 0.25;
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'parents') !== '',
    'Conditional mode retains a different coefficient');
$context->config->familyPartParameters['parents']['relationshipCoefficient'] = 0.5;
$context->config->relationshipCoefficientDisplay = 'never';
$check(RelationshipCoefficientBadge::render($mother, $context, '', 'parents') === '', 'Never mode hides the badge');
$disabled = new ExtendedFamily($child, $context->config);
$check($disabled->relationshipCoefficients === null && $disabled->bloodRelationships !== null,
    'Never mode creates no coefficient service while biological labels remain enabled');
$context->config->relationshipCoefficientDisplay = 'always';

// Test the real header's numeric formatting without loading additional core language files.
if (class_exists(\Fisharebest\Webtrees\I18N\Languages\German::class)) {
    $localeProperty = new ReflectionProperty(\Fisharebest\Webtrees\I18N::class, 'language');
    $germanLocale = new \Fisharebest\Webtrees\I18N\Languages\German();
} else {
    $localeProperty = new ReflectionProperty(\Fisharebest\Webtrees\I18N::class, 'locale');
    $germanLocale = \Fisharebest\Localization\Locale::create('de');
}
$previousLocale = $localeProperty->getValue();
$localeProperty->setValue(null, $germanLocale);
$headerPart = (object) ['efp' => (object) ['parents' => (object) ['partName' => 'parents']]];
$context->config->familyPartParameters['parents']['relationshipCoefficient'] = 0.125;
$header = $render('partials/family-part-header.phtml', [
    'extfam_obj' => $context, 'filterObj' => $headerPart, 'propName' => 'parents',
]);
$check(str_contains($header, '12,5') && !str_contains($header, '12.5'), 'Family-part percentage uses German decimal separator');
$context->config->familyPartParameters['parents']['relationshipCoefficient'] = 0.5;
$localeProperty->setValue(null, $previousLocale);

// Small inbred proband: parents are full siblings. No complex GEDCOM fixture is loaded.
$g1 = $person('COG1', "1 NAME Grandfather /Coefficient/");
$g2 = $person('COG2', "1 NAME Grandmother /Coefficient/");
$father = $person('COF', "1 NAME Father /Coefficient/\n1 FAMC @COGRAND@\n1 FAMS @COFAM@");
$mother = $person('COM', "1 NAME Mother /Coefficient/\n1 FAMC @COGRAND@\n1 FAMS @COFAM@");
$family('COGRAND', "1 HUSB @COG1@\n1 WIFE @COG2@\n1 CHIL @COF@\n1 CHIL @COM@");
$inbred = new RelationshipCoefficients($child, [$father, $mother]);
$inbredReport = $inbred->report($child);
$check(abs($inbredReport['result']->inbreedingProband - 0.25) < 1e-12
    && $inbredReport['inbreedingPaths'] && count($inbredReport['paths']) === 2,
    'Summary explanation uses paths between parents, not a self path');
$check(abs(array_sum(array_column($inbredReport['paths'], 'contribution')) - 0.25) < 1e-12,
    'Complete parental paths sum to the proband F');
$context->relationshipCoefficients = $inbred;
$check(str_contains(RelationshipCoefficientBadge::summary($context), '25%'), 'Nonzero F rendered independently in summary');

// Route factory permits only a generic module URL; names remain escaped in rendered content.
Registry::routeFactory(new class extends Fisharebest\Webtrees\Factories\RouteFactory {
    public function route(string $name, array $parameters = []): string { return '/module?' . http_build_query($parameters); }
});
$badge = RelationshipCoefficientBadge::render($mother, $context, 'test-module', 'parents');
$check(str_contains($badge, 'RelationshipCoefficient') && str_contains($badge, 'd-print-inline')
    && str_contains($badge, 'aria-label='), 'Interactive explanation and text-only print fallback');
$modal = $render('modals/relationship-coefficient.phtml', [
    'person' => $child, 'proband' => $child, 'report' => $inbredReport,
]);
$check(str_contains($modal, '25%') && str_contains($modal, 'COG1'),
    'Actual dialog includes coefficient and safe common-ancestor links');

// Real saved preferences, isolated in-memory SQLite only (no installed database).
if (method_exists(\Fisharebest\Webtrees\DB::class, 'attach')) {
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('PRAGMA foreign_keys = ON');
    \Fisharebest\Webtrees\DB::attach($pdo);
} else {
    $database = new \Illuminate\Database\Capsule\Manager();
    $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    $database->setAsGlobal();
    $pdo = $database->getConnection()->getPdo();
}
$pdo->exec('CREATE TABLE module_setting (module_name TEXT, setting_name TEXT, setting_value TEXT,
    PRIMARY KEY (module_name, setting_name))');
$settingsModule = new \Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyTabModule();
$settingsModule->setName('coefficient-test');
$coefficientOption = new ReflectionMethod($settingsModule, 'showRelationshipCoefficients');
$bloodOption = new ReflectionMethod($settingsModule, 'showBloodRelationships');
$check($coefficientOption->invoke($settingsModule) === true, 'New coefficient option enabled by default');
$displayOption = new ReflectionMethod($settingsModule, 'relationshipCoefficientDisplay');
foreach (['0', '1'] as $blood) {
    foreach (['0', '2', '1'] as $coefficient) {
        $settingsModule->setPreference('show_blood_relationships', $blood);
        $settingsModule->setPreference('show_relationship_coefficients', $coefficient);
        $check($coefficientOption->invoke($settingsModule) === ($coefficient !== '1')
            && $bloodOption->invoke($settingsModule) === ($blood === '0'), 'Saved options remain independent');
        $check($displayOption->invoke($settingsModule) === match ($coefficient) {
            '0' => 'always', '2' => 'different', '1' => 'never',
        },
            'Existing yes/no settings retain their meaning');
    }
}
$settingsModule->setPreference('show_relationship_coefficients', '2');
$check($displayOption->invoke($settingsModule) === 'different' && $coefficientOption->invoke($settingsModule),
    'Conditional mode survives a saved preference and enables calculation');
$settingsModule->setPreference('show_relationship_coefficients', '1');
try {
    $settingsModule->getRelationshipCoefficientAction($request);
    throw new RuntimeException('Disabled coefficient action must be denied.');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Disabled calculation cannot be opened through a saved URL');
}
echo "Targeted parent-role, coefficient and independent-option checks passed ($checks including bootstrap).\n";
