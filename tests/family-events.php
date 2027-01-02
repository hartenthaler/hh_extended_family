<?php

declare(strict_types=1);

// php -d extension=pdo_sqlite tests/family-events.php /path/to/webtrees-with-vendor [output-json]
// All preferences use an isolated in-memory SQLite database, never an installed tree database.
require __DIR__ . '/calculations.php';

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\GuestUser;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\View;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyConfig;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyTabModule;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\FamilyEventsPresenter;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\FamilyHeadingLink;
use Nyholm\Psr7\ServerRequest;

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
(new Fisharebest\Webtrees\Gedcom())->registerTags(Registry::elementFactory(), false);
$psr17 = new Nyholm\Psr7\Factory\Psr17Factory();
Registry::responseFactory(new Fisharebest\Webtrees\Factories\ResponseFactory($psr17, $psr17));
View::registerNamespace('events-fixture', __DIR__ . '/../resources/views/');
Registry::routeFactory(new class extends Fisharebest\Webtrees\Factories\RouteFactory {
    public function route(string $route_name, array $parameters = []): string
    {
        return '/route/' . rawurlencode($route_name) . '?' . http_build_query($parameters);
    }
});
$bornChild = $person('IC317B', "1 NAME Born /Child/\n1 BIRT\n2 DATE 2012\n1 BAPM\n2 DATE 2013");
$baptizedChild = $person('IC317T', "1 NAME Baptized /Child/\n1 CHR\n2 DATE 2014\n1 BAPM\n2 DATE 2015");
$privateChild = $person('IC317H', "1 NAME Hidden /Child/\n1 BIRT\n2 DATE 2017");
$privateChild->visible = false;
$hiddenBirthChild = $person('IC317D',
    "1 NAME Public /Child/\n1 BIRT\n2 DATE 2037\n2 RESN confidential\n1 CHR\n2 DATE 2016");
$privateLinkChild = $person('IC317L', "1 NAME Link Secret /Child/\n1 BIRT\n2 DATE 2018");
$familyEvents = $records['F317'] = new PrivacyFamily('F317', <<<'GEDCOM'
0 @F317@ FAM
1 HUSB @IPUBLIC@
1 WIFE @INAME@
1 CHIL @IC317B@
1 CHIL @IC317T@
1 CHIL @IC317H@
1 CHIL @IC317D@
1 CHIL @IC317L@
2 RESN confidential
1 MARR
2 DATE 1 JAN 1990
2 PLAC First city
1 DIV
2 DATE 2000
2 PLAC Second city
1 MARR
2 DATE 2005
2 PLAC Third city
1 ENGA Y
1 EVEN Celebration
2 TYPE Family celebration
2 DATE 2006
1 RESI
2 DATE 2010
2 PLAC Fourth city
1 MARR
2 DATE 2040
2 PLAC Hidden city
2 RESN confidential
1 NOTE A note is not a family event
1 CHAN
2 DATE 2026
GEDCOM, null, $tree);
$otherEvents = $records['F318'] = new PrivacyFamily('F318',
    "0 @F318@ FAM\n1 HUSB @IPUBLIC@\n1 MARR\n2 DATE 1960\n2 PLAC Other family city", null, $tree);
$selector = new FamilyEventsPresenter();
$formatFamily = $records['F320'] = new PrivacyFamily('F320',
    "0 @F320@ FAM\n1 HUSB @IPUBLIC@\n1 EVEN\n2 TYPE RELIGIOUS\n2 DATE 1980\n"
    . "2 PLAC Berlin, Brandenburg, Germany\n1 MARR\n2 TYPE RELI\n2 DATE 1981\n"
    . "1 MARR RELIGIOUS\n2 DATE 1982\n1 EVEN\n2 TYPE Unusual celebration\n2 DATE 1983",
    null, $tree);
$formatEvents = $selector->events($formatFamily);
foreach (array_slice($formatEvents, 0, 3) as $event) {
    $check($selector->eventLabel($event) === 'Religious marriage',
        'Religious marriage types use the core translation, including generic events and RELI');
}
$check($selector->eventLabel($formatEvents[3]) === 'Unusual celebration',
    'Unknown custom family event types retain their own label');
$events = $selector->events($familyEvents);
$check(count($events) === 6, 'All visible family events retained; metadata, links and notes excluded');
$check(count(array_filter($events, static fn ($event): bool => $event->tag() === 'FAM:MARR')) === 2,
    'Both marriages remain separate events');
$check(count(array_filter($events, static fn ($event): bool => !$event->date()->isOK())) === 1,
    'An undated event is retained');
$model = (object) [
    'config' => (object) ['showFamilyEvents' => true, 'showRelationshipToProband' => false],
    'proband' => (object) ['indi' => $public],
];
$icon = FamilyHeadingLink::render($familyEvents, $model, 'events-fixture');
$check(str_contains($icon, 'data-bs-target="#wt-ajax-modal"') && str_contains($icon, 'xref=F317'),
    'Heading icon uses the shared modal and the exact family XREF');
$check(!str_contains($icon, 'First city') && !str_contains($icon, 'Restricted'),
    'Heading does not preload event details or expose masked spouse names');
$headingEntry = (object) [
    'family' => $familyEvents,
    'familyStatus' => new Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatus('marriage'),
    'referencePersons' => [1 => $public, 2 => $public],
];
foreach (['child-family', 'children-in-law', 'co-siblings-in-law', 'family-reference',
    'nephews-and-nieces', 'partners', 'reference-person'] as $heading) {
    $html = $render('partials/family-part-renderers/grouped-headings/' . $heading . '.phtml', [
        'entry' => $headingEntry,
        'group' => (object) [
            'groupName' => $heading === 'nephews-and-nieces'
                ? Hartenthaler\Webtrees\Module\ExtendedFamily\Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING
                : 'Partners of siblings',
            'partner' => $public,
        ],
        'extfam_obj' => $model, 'module' => 'events-fixture',
        'coreLabels' => Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels::coreRelationshipLabels(),
        'prev_id' => '', 'prev_id1' => '', 'prev_id2' => '', 'i' => 1, 'indi' => $public,
        'individual' => $public, 'propName' => 'parents',
    ]);
    $check(str_contains($html, 'data-wt-href=') && str_contains($html, 'xref=F317'),
        'Dialog icon integrated into heading: ' . $heading);
}
$parentsGroup = (object) [
    'partner' => $public, 'entries' => [], 'partnerFamilies' => [$familyEvents],
    'family' => $familyEvents, 'familyStatus' => $headingEntry->familyStatus,
];
$html = $render('partials/family-part-renderers/parents-in-law.phtml', [
    'filterObj' => (object) ['efp' => (object) ['parents_in_law' => (object) ['groups' => [$parentsGroup]]]],
    'propName' => 'parents_in_law', 'extfam_obj' => $model, 'module' => 'events-fixture',
]);
$check(substr_count($html, 'data-wt-href=') === 2, 'Parents-in-law offer details for both family references');
$model->config->showFamilyEvents = false;
$check(!str_contains(FamilyHeadingLink::render($familyEvents, $model, 'events-fixture'), '<button'),
    'Administrator setting hides event icons');
$model->config->showFamilyEvents = true;
$check(!str_contains(FamilyHeadingLink::render($family, $model, 'events-fixture'), '<button'),
    'Families with no events have no icon');
$familyEvents->visible = false;
$check($selector->events($familyEvents) === []
    && !str_contains(FamilyHeadingLink::render($familyEvents, $model, 'events-fixture'), '<button'),
    'A private family has no visible events or dialog icon');
$familyEvents->visible = true;
$check($selector->children($familyEvents) === [$bornChild, $baptizedChild, $hiddenBirthChild],
    'Core children selection hides private records and confidential CHIL links');
$check($selector->childDate($baptizedChild)['date'] === '—', 'Baptism fallback is disabled by default');
$check(str_contains($selector->childDate($baptizedChild, true)['date'], '2014'),
    'Enabled baptism fallback uses CHR first by default');
$check(str_contains($selector->childDate($baptizedChild, true, 'BAPM')['date'], '2015'),
    'Administrator BAPM priority is respected');
$check(str_contains($selector->childDate($bornChild, true, 'BAPM')['date'], '2012'),
    'A visible dated birth always wins over baptism');
$check(!str_contains($selector->childDate($hiddenBirthChild, true)['date'], '2037')
    && str_contains($selector->childDate($hiddenBirthChild, true)['date'], '2016'),
    'A private birth cannot enter the date fallback');
$check($selector->childDate($privateChild, true)['date'] === '—', 'Private child supplies no dates');
$tree->preferences['SHOW_LIVING_NAMES'] = '2';
$check(in_array($privateChild, $selector->children($familyEvents), true)
    && $selector->childDate($privateChild, true)['date'] === '—',
    'Allowed name-only visibility does not grant birth-date access');
$tree->preferences['SHOW_LIVING_NAMES'] = '0';
$childOnlyFamily = $records['F319'] = new PrivacyFamily('F319', "0 @F319@ FAM\n1 CHIL @IC317B@", null, $tree);
$check(str_contains(FamilyHeadingLink::render($childOnlyFamily, $model, 'events-fixture'), '<button'),
    'A family with visible children can open details even without recorded events');
$eventsModule = new ExtendedFamilyTabModule();
$eventsModule->setName('events-fixture');
$eventsModule->setEnabled(true);
$accessRow->module_name = $eventsModule->name();
$accessRow->access_level = 2;
$eventRequest = (new ServerRequest('GET', '/module'))
    ->withAttribute('user', new GuestUser())->withAttribute('tree', $tree)
    ->withQueryParams(['proband' => 'IPUBLIC', 'xref' => 'F317']);
$rendered = (string) $eventsModule->getFamilyEventsAction($eventRequest)->getBody();
$formatRequest = $eventRequest->withQueryParams(['proband' => 'IPUBLIC', 'xref' => 'F320']);
$formatted = (string) $eventsModule->getFamilyEventsAction($formatRequest)->getBody();
$check(str_contains($formatted, 'Berlin, Brandenburg, Germany')
    && str_contains($formatted, 'Religious marriage'), 'Dialog renders full places and translated religious marriages');
$eventsModule->setPreference('place_format', '5');
$formatted = (string) $eventsModule->getFamilyEventsAction($formatRequest)->getBody();
$check(str_contains($formatted, 'Berlin') && !str_contains($formatted, 'Brandenburg')
    && !str_contains($formatted, 'Germany'), 'Saved city-only preference abbreviates event places in the dialog');
$eventsModule->setPreference('place_format', '10');
$formatted = (string) $eventsModule->getFamilyEventsAction($formatRequest)->getBody();
$check(str_contains($formatted, 'Berlin, Germany') && !str_contains($formatted, 'Brandenburg'),
    'Saved city-and-country preference abbreviates event places in the dialog');
$eventsModule->setPreference('place_format', '0');
Registry::cache()->array()->forget('all-modules');
Registry::cache()->array()->remember('all-modules', static fn () => new $moduleCollection([
    $eventsModule,
    new Fisharebest\Webtrees\Module\LanguageEnglishUnitedStates(),
    new Fisharebest\Webtrees\Module\LanguageGerman(),
]));
Fisharebest\Webtrees\I18N::init('de');
$german = (string) $eventsModule->getFamilyEventsAction($formatRequest)->getBody();
$check(substr_count($german, '<th scope="row">Kirchliche Trauung</th>') === 3,
    'Religious marriage uses the German core translation in the actual dialog');
$germanHeading = $render('partials/family-part-renderers/parents-in-law.phtml', [
    'filterObj' => (object) ['efp' => (object) ['parents_in_law' => (object) ['groups' => [$parentsGroup]]]],
    'propName' => 'parents_in_law', 'extfam_obj' => $model, 'module' => 'events-fixture',
]);
$check(str_contains($germanHeading, 'Eltern von <span class="hh_extended_family_name">'),
    'German parents-in-law heading identifies the partner whose parents are shown');
Fisharebest\Webtrees\I18N::init('en-US');
$familyLink = Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks::recordLink($familyEvents);
$familyName = Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks::recordName($familyEvents);
$check(substr_count($rendered, $familyName) === 1 && substr_count($rendered, $familyLink) === 1,
    'Dialog identifies the family once and retains its privacy-safe family-page link');
$check(str_contains($rendered, 'class="hh-extended-family-events-family">' . $familyLink),
    'The single family reference is linked at the top');
$check(str_contains($rendered, 'First city') && str_contains($rendered, 'Third city'),
    'Dialog renders dates and places for both marriages');
$check(str_contains($rendered, '1990') && str_contains($rendered, '2005'), 'Dates use the core renderer');
$check(!str_contains($rendered, 'Hidden city') && !str_contains($rendered, 'Restricted'),
    'Dialog respects fact and spouse-name privacy');
$check(str_contains($rendered, 'modal-header') && str_contains($rendered, 'modal-footer'),
    'Dialog uses the webtrees modal header and close controls');
$check(str_contains($rendered, 'Born') && str_contains($rendered, 'Baptized')
    && !str_contains($rendered, 'Hidden /Child/') && !str_contains($rendered, 'Link Secret'),
    'Dialog includes the visible children without private children or hidden links');
$check(str_contains($rendered, '2012') && !str_contains($rendered, '2014') && !str_contains($rendered, '2037'),
    'Dialog starts with birth-only dates and never exposes a hidden birth');
$eventsModule->setPreference('use_baptism_as_birth_fallback', '0');
$withBaptism = (string) $eventsModule->getFamilyEventsAction($eventRequest)->getBody();
$check(str_contains($withBaptism, '2014') && str_contains($withBaptism, '2016'),
    'The saved administrator fallback setting controls child dates in the dialog');
$eventsModule->setPreference('baptism_fallback_priority', 'BAPM');
$withPriority = (string) $eventsModule->getFamilyEventsAction($eventRequest)->getBody();
$check(str_contains($withPriority, '2015') && !str_contains($withPriority, '2014'),
    'The saved administrator priority controls baptism fallback in the dialog');
$other = (string) $eventsModule->getFamilyEventsAction(
    $eventRequest->withQueryParams(['proband' => 'IPUBLIC', 'xref' => 'F318'])
)->getBody();
$check(str_contains($other, 'Other family city') && !str_contains($other, 'First city'),
    'Opening a second family cannot reuse the first family events');
$tree->role = 'admin';
$manager = (string) $eventsModule->getFamilyEventsAction($eventRequest)->getBody();
$check(str_contains($manager, 'Hidden city'), 'Authorized managers can view restricted family events');
$tree->role = 'none';
$familyEvents->visible = false;
try {
    $eventsModule->getFamilyEventsAction($eventRequest);
    throw new RuntimeException('Private family endpoint should deny access');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Direct requests cannot bypass family privacy');
}
$familyEvents->visible = true;
$public->visible = false;
try {
    $eventsModule->getFamilyEventsAction($eventRequest);
    throw new RuntimeException('Private proband endpoint should deny access');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Direct requests cannot bypass proband privacy');
}
$public->visible = true;
$accessRow->access_level = 0;
try {
    $eventsModule->getFamilyEventsAction($eventRequest);
    throw new RuntimeException('Restricted module endpoint should deny access');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Direct requests enforce module access permissions');
}
$accessRow->access_level = 2;
$eventsModule->setPreference('show_family_events', '1');
try {
    $eventsModule->getFamilyEventsAction($eventRequest);
    throw new RuntimeException('Disabled feature endpoint should deny access');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Disabled feature cannot be opened through a saved URL');
}
$parameters = (new ReflectionClass(ExtendedFamilyConfig::class))->getConstructor()->getParameters();
$last = $parameters[32];
$check($last->getName() === 'showFamilyEvents' && $last->getDefaultValue() === true,
    'Runtime preference is appended and enabled by default');
if (isset($argv[2])) {
    file_put_contents($argv[2], json_encode([
        'icon' => $icon, 'dialog' => $rendered, 'otherDialog' => $other, 'modal' => view('modals/ajax'),
    ],
        JSON_THROW_ON_ERROR));
}
echo "$checks privacy, calculation and family-event checks passed\n";
