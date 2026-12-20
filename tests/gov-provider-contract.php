<?php

declare(strict_types=1);

// php tests/gov-provider-contract.php <webtrees-core> <gov4webtrees> <cft-test-fixtures>
$source = rtrim($argv[2] ?? '', '/\\');
$fixtures = rtrim($argv[3] ?? '', '/\\');
$argv = array_slice($argv, 0, 2);
require __DIR__ . '/family-events.php';
require $fixtures . '/gov-api-fixture.php';
if (!class_exists(Fisharebest\Localization\Locale::class)) {
    echo "Installed GOV provider requires the legacy localization API; unavailable on this core.\n";
    exit(0);
}
foreach (['JulianDayInterval', 'GovHierarchyRequest', 'GovHierarchyRequestArgs', 'GovHierarchy', 'GovHierarchyUtils'] as $class) {
    require $source . '/Model/' . $class . '.php';
}
$module = new Cissee\Webtrees\Module\Gov4Webtrees\Gov4WebtreesModule();
$module->setName('fake_gov');
$bridge = new Hartenthaler\Webtrees\Module\ExtendedFamily\Places\VestaGovBridge($module, $tree);
$bridge->setDeadline(microtime(true) + 6);
use Cissee\Webtrees\Module\Gov4Webtrees\FunctionsGov as F;
use Cissee\Webtrees\Module\Gov4Webtrees\GovObject as O;
use Cissee\Webtrees\Module\Gov4Webtrees\GovProperty as P;
F::$objects = [
    'town' => new O('town', 'Public Town', 2, [new P('old', 1, 2400000), new P('new', 2400000, 3000000)]),
    'old' => new O('old', 'Old Country', 1), 'new' => new O('new', 'New Country', 1),
];
$rows = $bridge->lookup('town', [2399999, 2400000]);
$check(array_column($rows, 'label') === ['Public Town, Old Country', 'Public Town, New Country'],
    'Installed GOV4Webtrees API retains historical variants');
$check($bridge->initArgs()->withInternalLinks() === 0, 'GOV bridge does not disclose internal links');
echo "Installed GOV provider API contract passed offline\n";
