<?php

declare(strict_types=1);

// php -d extension=pdo_sqlite tests/family-part-preferences.php /path/to/webtrees
// Real core preference APIs; isolated in-memory SQLite, never an installed database.
require __DIR__ . '/privacy.php';

use Fisharebest\Webtrees\DB;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartRegistry;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyTabModule;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Settings\FamilyPartPreferences as Preferences;

$checks = 0;
$parts = ['parents', 'siblings', 'children'];
$orders = [
    [[], $parts],
    [['children', 'retired', 'parents'], ['children', 'parents', 'siblings']],
    [['children', 'parents', 'siblings'], ['children', 'parents', 'siblings']],
    [['parents', 'parents', '', 'unknown', ' children ', null, []], $parts],
    [['children', 'siblings'], ['children', 'parents', 'siblings']],
];
foreach ($orders as [$saved, $expected]) {
    $check(Preferences::normalizeOrder($parts, $saved) === $expected,
        'Order normalized without losing custom ordering: ' . json_encode($saved));
}
$saved = ['order' => 'children,old,parents', 'status-old' => '0', 'select-old' => 'on',
    'status-ghost' => 'on', 'select-ghost' => '0', 'show_labels' => '1'];
$migrated = Preferences::normalize($parts, $saved, ['old' => 'siblings']);
$check($migrated['order'] === 'children,siblings,parents', 'Rename retains its saved position');
$check($migrated['status-siblings'] === '0' && $migrated['select-siblings'] === 'on', 'Rename preserves both switches');
$check(array_intersect_key($migrated, array_flip(['status-old', 'select-old', 'status-ghost', 'select-ghost'])) === [],
    'Obsolete flags removed, including orphan flags');
$check($migrated['show_labels'] === '1', 'Unrelated setting preserved');
$check(Preferences::normalize($parts, $migrated, ['old' => 'siblings']) === $migrated, 'Migration is idempotent');
$collision = Preferences::normalize($parts, $saved + [
    'status-siblings' => 'on', 'select-siblings' => '0',
], ['old' => 'siblings']);
$check($collision['status-siblings'] === 'on' && $collision['select-siblings'] === '0', 'Current ID settings win over alias');
$check(Preferences::normalizeOrder($parts, ['old', 'children', 'siblings', 'parents'], ['old' => 'siblings'])
    === ['children', 'siblings', 'parents'], 'Current ID position wins over alias');

if (method_exists(DB::class, 'attach')) {
    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('PRAGMA foreign_keys = ON');
    DB::attach($pdo);
} else {
    $database = new Illuminate\Database\Capsule\Manager();
    $database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    $database->setAsGlobal();
    $pdo = $database->getConnection()->getPdo();
}
$pdo->exec('CREATE TABLE module_setting (module_name TEXT, setting_name TEXT, setting_value TEXT,
    PRIMARY KEY (module_name, setting_name))');
$settings = new ExtendedFamilyTabModule();
$settings->setName('family-parts-fixture');
$other = new ExtendedFamilyTabModule();
$other->setName('unrelated-module');
$other->setPreference('status-retired', 'on');
foreach (['order' => 'children,retired,parents,parents,,siblings', 'status-retired' => 'on',
    'select-retired' => 'on', 'status-orphan' => '0', 'select-orphan' => 'on', 'show_labels' => '1',
    'status-parents' => '0', 'select-parents' => 'on', 'status-siblings' => 'on', 'select-siblings' => '0',
    'status-children' => '0', 'select-children' => '0'] as $key => $value) {
    $settings->setPreference($key, $value);
}
$read = static function () use ($pdo): array {
    return $pdo->query("SELECT setting_name, setting_value FROM module_setting WHERE module_name = 'family-parts-fixture'")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
};
$allParts = FamilyPartRegistry::listFamilyParts();
$shownMethod = new ReflectionMethod($settings, 'getShownFamilyParts');
$shown = $shownMethod->invoke($settings);
$stored = $read();
$check(count($shown) === count($allParts) && array_diff($allParts, array_keys($shown)) === [], 'Rendered order includes every current part once');
$check(!isset($shown['retired']) && array_intersect_key($stored,
    array_flip(['status-retired', 'select-retired', 'status-orphan', 'select-orphan'])) === [],
    'Load removes obsolete persisted settings before rendering: '
    . json_encode($stored));
$check($stored['order'] === implode(',', array_keys($shown)), 'Normalized order persisted');
$check(!$shown['parents']->defaultEnabled && $shown['parents']->selectable, 'Disabled default remains user-selectable');
$check($shown['siblings']->defaultEnabled && $shown['siblings']->selectable, 'Enabled default remains selectable');
$check(!$shown['children']->enabled && !$shown['children']->selectable, 'Unavailable part remains unavailable');
$check($other->getPreference('status-retired') === 'on' && $stored['show_labels'] === '1', 'Other module and unrelated preferences untouched');
$changes = $pdo->query('SELECT total_changes()')->fetchColumn();
$shownMethod->invoke($settings);
$check($pdo->query('SELECT total_changes()')->fetchColumn() === $changes, 'Repeated load performs no preference writes');
$selected = $shownMethod->invoke($settings, ['parents', 'children', 'retired']);
$check($selected['parents']->enabled && !$selected['children']->enabled && !isset($selected['retired']), 'Personal selection still respects admin availability');

$settings->setPreference('status-retired', 'on');
(new ReflectionMethod($settings, 'postAdminActionEfp'))->invoke($settings, [
    'order' => ['children', 'parents', 'parents', 'retired'],
    'status-parents' => 'on', 'select-parents' => 'on', 'status-retired' => 'on', 'select-retired' => 'on',
]);
$stored = $read();
$check(array_intersect_key($stored, array_flip(['status-retired', 'select-retired'])) === [],
    'Saving cannot reintroduce obsolete keys');
$check(count(explode(',', $stored['order'])) === count($allParts), 'Saving completes and deduplicates submitted order');
$check($stored['status-parents'] === 'on' && $stored['status-children'] === '0', 'Saving retains current switch semantics');
$empty = new ExtendedFamilyTabModule();
$empty->setName('fresh-module');
$defaults = $shownMethod->invoke($empty);
$check(array_keys($defaults) === $allParts, 'Fresh installation uses canonical order');
$check(count(array_filter($defaults, static fn (object $part): bool => $part->enabled)) === count($allParts), 'Fresh installation retains enabled defaults');

echo "$checks family-part preference checks passed\n";
