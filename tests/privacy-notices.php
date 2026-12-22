<?php

declare(strict_types=1);

// php -d extension=pdo_sqlite tests/privacy-notices.php <webtrees-root>
// Isolated settings database and provider metadata only; no GOV or other HTTP request.
require __DIR__ . '/privacy.php';

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Registry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyTabModule;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceDisplayConfig;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Places\VestaGovProvider;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Privacy\GovNotice;

if (method_exists(DB::class, 'attach')) {
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('PRAGMA foreign_keys = ON');
    DB::attach($pdo);
} else {
    $database = new \Illuminate\Database\Capsule\Manager();
    $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    $database->setAsGlobal();
    $pdo = $database->getConnection()->getPdo();
}
$pdo->exec('CREATE TABLE module_setting (module_name TEXT, setting_name TEXT, setting_value TEXT,
    PRIMARY KEY (module_name, setting_name))');
$supplier = new ExtendedFamilyTabModule();
$supplier->setName('privacy-notice-test');
$check($supplier->privacyNotices() === [], 'Default local place sources report no external GOV service');
$supplier->setPreference('place_display_sources', 'gov_historical,gov_current');
$check(!VestaGovProvider::enabled() && $supplier->privacyNotices() === [],
    'Selecting GOV without an available provider reports no configured transfer');
foreach ([['gov_historical'], ['gov_current'], ['gov_historical', 'gov_current']] as $sources) {
    $notice = GovNotice::forPlaces(new PlaceDisplayConfig($sources), true);
    $services = $notice['third_party_services'] ?? [];
    $check(count($services) === 1 && $services[0]['service_id'] === 'gov' && $services[0]['name'] === 'GOV'
        && $services[0]['url'] === 'https://gov.genealogy.net/' && $services[0]['country'] === 'Germany',
        'Each GOV mode uses the shared service identity once');
    $check($services[0]['privacy_url'] === 'https://www.compgen.de/datenschutzerklaerung/',
        'Provider privacy information links to the CompGen privacy policy');
    $text = $services[0]['description'];
    $check(str_contains($text, 'not sent to GOV') && str_contains($services[0]['data'][0], 'server IP address'),
        'Notice distinguishes public identifiers/server metadata from personal records');
    $check(GovNotice::forPlaces(new PlaceDisplayConfig($sources), false) === [],
        'Unavailable provider never creates a service notice');
}
$check(GovNotice::forPlaces(new PlaceDisplayConfig(['plac', 'loc_historical', 'loc_current']), true) === [],
    'Local PLAC/LOC alone do not report GOV, even if its provider is installed');

// Metadata stub only: accessing a client would fail rather than issue any network request.
eval('namespace Cissee\\Webtrees\\Module\\Gov4Webtrees;
class Gov4WebtreesModule extends \\Hartenthaler\\Webtrees\\Module\\ExtendedFamily\\ExtendedFamilyTabModule {
    public function __get(string $name): mixed { throw new \\LogicException("Privacy notices must not create a GOV client"); }
}');
$provider = new \Cissee\Webtrees\Module\Gov4Webtrees\Gov4WebtreesModule();
$provider->setName('gov-notice-provider');
Registry::cache(new \Fisharebest\Webtrees\Factories\CacheFactory());
Registry::cache()->array()->remember('all-modules', static fn () => new $moduleCollection([$provider]));
$compatible = class_exists(\Fisharebest\Localization\Locale::class) && class_exists(\GuzzleHttp\Client::class);
$check(VestaGovProvider::enabled() === $compatible, 'Same local compatibility gate as the live provider');
$check((($supplier->privacyNotices()['third_party_services'] ?? []) !== []) === $compatible,
    'Real module notice follows the selected sources and compatible enabled provider');
$provider->setEnabled(false);
$check(!VestaGovProvider::enabled() && $supplier->privacyNotices() === [],
    'Disabling the provider removes the external-service notice');
$provider->setEnabled(true);
$supplier->setPreference('place_display_sources', 'plac');
$check($supplier->privacyNotices() === [], 'Disabling the GOV source removes the notice');
echo "Targeted conditional GOV privacy-notice checks passed ($checks including privacy bootstrap).\n";
