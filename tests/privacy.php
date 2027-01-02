<?php

declare(strict_types=1);

// php tests/privacy.php /path/to/webtrees-with-vendor
// Synthetic records and users only; no installed database is accessed.
use Fisharebest\Webtrees\Auth;
use Fisharebest\Webtrees\Container;
use Fisharebest\Webtrees\Contracts\UserInterface;
use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\GuestUser;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\TreeService;
use Fisharebest\Webtrees\Services\UserService;
use Fisharebest\Webtrees\Session;
use Fisharebest\Webtrees\Tree;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyTabModule;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ProbandName;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Services\ClippingsCartWriter;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\WebtreesCompatibility;

require rtrim($argv[1] ?? '', '/\\') . '/vendor/autoload.php';
require __DIR__ . '/../autoload.php';
require __DIR__ . '/../src/ExtendedFamilyTabModule.php';

Registry::container(new Container());
Registry::cache(new Fisharebest\Webtrees\Factories\CacheFactory());
Registry::elementFactory(new Fisharebest\Webtrees\Factories\ElementFactory());
Registry::calendarDateFactory(new Fisharebest\Webtrees\Factories\CalendarDateFactory());
Registry::routeFactory(new class extends Fisharebest\Webtrees\Factories\RouteFactory {
    public function route(string $route_name, array $parameters = []): string
    {
        if ($route_name !== Fisharebest\Webtrees\Http\Controllers\FamilyPage::class
            || array_keys($parameters) !== ['tree', 'xref']) {
            throw new RuntimeException('Expected a family route without a name-bearing slug');
        }
        return '/tree/' . rawurlencode($parameters['tree']) . '/family/' . rawurlencode($parameters['xref']);
    }
});
Registry::container()->set(UserService::class, (new ReflectionClass(UserService::class))->newInstanceWithoutConstructor());
$moduleCollection = (new ReflectionMethod(Fisharebest\Webtrees\Services\ModuleService::class, 'all'))->getReturnType()->getName();
Registry::cache()->array()->remember('all-modules', static fn () => new $moduleCollection([new Fisharebest\Webtrees\Module\LanguageEnglishUnitedStates()]));
I18N::init('en-US');
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    ++$checks;
};

class PrivacyTree extends Tree
{
    public string $role = 'none';
    public array $preferences = ['HIDE_LIVE_PEOPLE' => '1', 'SHOW_PRIVATE_RELATIONSHIPS' => '0', 'SHOW_LIVING_NAMES' => '0'];
    public array $factPrivacy = [];
    public array $individualFactPrivacy = [];

    public function __construct()
    {
        parent::__construct(777, 'privacy-fixture', 'Privacy fixture', '', '', true, false, null, null);
    }

    public function getPreference(string $setting_name, ?string $default = null): string
    {
        return $this->preferences[$setting_name] ?? ($default ?? '');
    }

    public function getUserPreference(UserInterface $user, string $setting_name, string $default = ''): string
    {
        return $setting_name === UserInterface::PREF_TREE_ROLE ? $this->role : $default;
    }

    public function getFactPrivacy(): array { return $this->factPrivacy; }
    public function getIndividualFactPrivacy(): array { return $this->individualFactPrivacy; }
    public function getIndividualPrivacy(): array { return []; }
}

trait PrivacyVisibility
{
    public bool $visible = true;

    public function canShow(mixed $access_level = null): bool
    {
        return $access_level === WebtreesCompatibility::hiddenAccessLevel() || $this->visible || Auth::isManager($this->tree());
    }

    public function url(): string
    {
        return '/record/' . $this->xref() . '/name-bearing-slug';
    }
}

class PrivacyIndividual extends Individual { use PrivacyVisibility; }
class PrivacyFamily extends Family { use PrivacyVisibility; }

// Fact privacy, names, relationships and parsers are the real core methods.
// Only record lookup and record-level visibility are controlled by fixtures.
$records = [];
foreach (['Individual', 'Family', 'Note', 'Media', 'Source', 'Repository', 'Submitter', 'Location'] as $type) {
    $recordClass = 'Fisharebest\\Webtrees\\' . $type;
    $factoryClass = 'Fisharebest\\Webtrees\\Factories\\' . $type . 'Factory';
    $registryMethod = lcfirst($type) . 'Factory';
    if (!class_exists($recordClass) || !class_exists($factoryClass) || !method_exists(Registry::class, $registryMethod)) {
        continue;
    }
    if (!in_array($type, ['Individual', 'Family'], true)) {
        eval('class Privacy' . $type . ' extends \\' . $recordClass . ' { use PrivacyVisibility; }');
    }
    $fixtureFactory = 'Privacy' . $type . 'Factory';
    eval('class ' . $fixtureFactory . ' extends \\' . $factoryClass . ' {
        public function make(string $xref, \\Fisharebest\\Webtrees\\Tree $tree, ?string $gedcom = null): ?\\' . $recordClass . ' {
            global $records;
            $record = $records[$xref] ?? null;
            return $record instanceof \\' . $recordClass . ' ? $record : null;
        }
    }');
    Registry::$registryMethod(new $fixtureFactory());
}
$tree = new PrivacyTree();
$person = static function (string $xref, string $facts) use ($tree, &$records): PrivacyIndividual {
    return $records[$xref] = new PrivacyIndividual($xref, '0 @' . $xref . "@ INDI\n" . $facts, null, $tree);
};
$public = $person('IPUBLIC', "1 NAME Visible /Person/\n1 SEX M");
$hiddenName = $person('INAME', "1 NAME Restricted /Surname/\n2 RESN confidential\n1 SEX F");
$check($hiddenName->facts(['NAME'])->isEmpty(), 'Core excludes restricted NAME fact');
$check(RecordLinks::individualName($hiddenName) === 'Private', 'Restricted individual name is redacted');
$check(!str_contains(RecordLinks::individualLink($hiddenName), '<a'), 'Restricted name does not enter an individual URL');
$family = $records['F1'] = new PrivacyFamily('F1', "0 @F1@ FAM\n1 HUSB @IPUBLIC@\n1 WIFE @INAME@", null, $tree);
$check(!str_contains(RecordLinks::familyName($family), 'Restricted'), 'Family name redacts restricted spouse name');
$check(str_contains(RecordLinks::familyName($family), 'Visible'), 'Public spouse name remains available');
$check(!str_contains(RecordLinks::recordLink($family), 'name-bearing-slug'), 'Family URL cannot reveal restricted names');
$check(str_contains(RecordLinks::recordLink($family), '/family/F1'), 'Visible family with a masked spouse name retains a slug-free link');
foreach ([true, false] as $short) {
    $niceName = ProbandName::findNiceName($hiddenName, $short);
    $check($niceName->name === 'Private' && $niceName->forFamilyOf === 'Private' && $niceName->plain === 'Private', 'Proband names use same privacy checks');
}
$hidden = $person('IPRIVATE', '1 NAME Hidden /Person/');
$hidden->visible = false;
$check(RecordLinks::individualName($hidden) === 'Private', 'Private individual name hidden by default');
$tree->preferences['SHOW_LIVING_NAMES'] = '2';
$check(str_contains(RecordLinks::individualName($hidden), 'Hidden'), 'Core setting allowing names of private people respected');
$check(!str_contains(RecordLinks::individualLink($hidden), '<a'), 'Name-only visibility does not grant record link');
$check(str_contains(ProbandName::findNiceName($hidden, true)->name, 'Hidden'), 'Permitted name-only display retained in short-name mode');
$tree->preferences['SHOW_LIVING_NAMES'] = '0';
$tree->role = 'admin';
$check(str_contains(RecordLinks::individualName($hiddenName), 'Restricted'), 'Authorized manager can see restricted name');
$check(str_contains(RecordLinks::recordLink($family), '<a'), 'Authorized manager can follow family link');
$tree->role = 'none';

$labels = $person('ILABELS', "1 NAME Label /Person/\n1 BIRT\n2 AGE STILLBORN\n2 _GODP Confidential witness\n2 RESN confidential\n1 DEAT\n2 AGE INFANT\n2 RESN confidential\n1 ASSO @IPUBLIC@\n2 RELA twin\n2 RESN confidential\n1 FAMC @F1@\n2 STAT disproven\n2 RESN confidential");
$check(PersonLabels::generateChildLabels($labels) === [], 'Labels do not use confidential facts');
$associatedPart = new Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationEntryBuilder();
$check($associatedPart->entries($labels) === [], 'Associations do not use confidential facts');
$publicAssociation = $person('IASSO', "1 NAME Association /Person/\n1 BIRT\n2 _GODP Public witness\n2 _ASSO @IPUBLIC@\n3 RELA witness\n1 ASSO @IPUBLIC@\n2 RELA twin\n1 DEAT\n2 AGE INFANT\n1 FAMC @F1@\n2 STAT proven");
$check(count($associatedPart->entries($publicAssociation)) === 2, 'Public free-text and linked witnesses retained');
$visibleLabels = PersonLabels::generateChildLabels($publicAssociation);
$check(in_array('Twin', $visibleLabels, true) && in_array('Died as infant', $visibleLabels, true) && in_array('Linkage proven', $visibleLabels, true), 'Visible labels retained');
$publicAssociation->visible = false;
$check($associatedPart->entries($publicAssociation) === [], 'Private origin record supplies no association details');
$check(PersonLabels::generateChildLabels($publicAssociation) === [], 'Private origin record supplies no labels');
$publicAssociation->visible = true;
$tree->role = 'admin';
$check(count($associatedPart->entries($labels)) === 1, 'Authorized manager sees restricted witness');
$check(in_array('Twin', PersonLabels::generateChildLabels($labels), true), 'Authorized manager sees restricted labels');
$tree->role = 'none';
$tree->factPrivacy = ['BIRT' => WebtreesCompatibility::hiddenAccessLevel()];
$check($associatedPart->entries($publicAssociation) === [], 'Default fact privacy applied to associations');
$tree->factPrivacy = [];
$tree->individualFactPrivacy = ['IASSO' => ['DEAT' => WebtreesCompatibility::hiddenAccessLevel()]];
$check(!in_array('Died as infant', PersonLabels::generateChildLabels($publicAssociation), true), 'Individual fact privacy applied to labels');
$tree->individualFactPrivacy = [];

// #360: PEDI and STAT belong to the displayed child-family link, not the first FAMC.
$birthFamily = $records['F360B'] = new PrivacyFamily('F360B', "0 @F360B@ FAM", null, $tree);
$adoptiveFamily = $records['F360A'] = new PrivacyFamily('F360A', "0 @F360A@ FAM", null, $tree);
$birthLink = "1 FAMC @F360B@\n2 PEDI birth\n2 STAT proven";
$adoptiveLink = "1 FAMC @F360A@\n2 PEDI adopted\n2 STAT challenged";
$adoptedLabel = Registry::elementFactory()->make('INDI:FAMC:PEDI')->value('adopted', $tree);
foreach ([[$birthLink, $adoptiveLink], [$adoptiveLink, $birthLink]] as $index => $links) {
    $child = $person('I360' . $index, "1 NAME Two /Families/\n" . implode("\n", $links));
    $birthLabels = PersonLabels::generateChildLabels($child, $birthFamily);
    $adoptiveLabels = PersonLabels::generateChildLabels($child, $adoptiveFamily);
    $check(in_array('Linkage proven', $birthLabels, true) && !in_array($adoptedLabel, $birthLabels, true),
        'Birth-family labels use its own PEDI/STAT regardless of FAMC order');
    $check(in_array($adoptedLabel, $adoptiveLabels, true)
        && in_array('Linkage challenged', $adoptiveLabels, true)
        && !in_array('Linkage proven', $adoptiveLabels, true),
        'Adoptive-family labels use its own PEDI/STAT regardless of FAMC order');
    $check(PersonLabels::generateChildLabels($child) === ($index === 0 ? $birthLabels : $adoptiveLabels),
        'No family context retains the first-child-family fallback');
    $check(PersonLabels::generateChildLabels($child, $family) === [],
        'An unrelated displayed family does not borrow labels from another FAMC');
}
$restrictedLink = $person('I360R', "1 NAME Restricted /Link/\n" . $birthLink
    . "\n" . $adoptiveLink . "\n2 RESN confidential");
$check(PersonLabels::generateChildLabels($restrictedLink, $adoptiveFamily) === [],
    'A protected FAMC fact supplies no family-specific labels or fallback');
$adoptiveFamily->visible = false;
$check(PersonLabels::generateChildLabels($child, $adoptiveFamily) === [],
    'A protected displayed family supplies no pedigree or status labels');
$adoptiveFamily->visible = true;

// Link visibility and target-record visibility are independent requirements.
$visibleLinks = [];
$hiddenLinks = [];
foreach (['Note' => 'NOTE', 'Media' => 'OBJE', 'Source' => 'SOUR', 'Submitter' => 'SUBM', 'Location' => '_LOC'] as $type => $tag) {
    $class = 'Privacy' . $type;
    if (!class_exists($class)) {
        continue;
    }
    foreach (['PUBLIC', 'SECRET'] as $suffix) {
        $xref = strtoupper($type) . $suffix;
        $records[$xref] = new $class($xref, '0 @' . $xref . '@ ' . $tag, null, $tree);
        ${$suffix === 'PUBLIC' ? 'visibleLinks' : 'hiddenLinks'}[] = '2 ' . $tag . ' @' . $xref . '@';
    }
}
$export = $person('IEXPORT', "1 NAME Export /Person/\n1 OCCU Public event\n" . implode("\n", $visibleLinks) . "\n1 BIRT\n" . implode("\n", $hiddenLinks) . "\n2 RESN confidential");
$records['REPOPUBLIC'] = new PrivacyRepository('REPOPUBLIC', '0 @REPOPUBLIC@ REPO', null, $tree);
$records['REPOSECRET'] = new PrivacyRepository('REPOSECRET', '0 @REPOSECRET@ REPO', null, $tree);
$records['SOURCEPUBLIC'] = new PrivacySource('SOURCEPUBLIC', "0 @SOURCEPUBLIC@ SOUR\n1 REPO @REPOPUBLIC@\n1 REPO @REPOSECRET@\n2 RESN confidential", null, $tree);
Session::put('cart', []);
(new ClippingsCartWriter())->addIndividualToCart($export);
$cart = Session::get('cart')[$tree->name()] ?? [];
foreach (array_keys($records) as $xref) {
    if (str_ends_with($xref, 'SECRET')) {
        $check(!isset($cart[$xref]), 'Hidden link omitted: ' . $xref);
    }
}
foreach ($visibleLinks as $line) {
    preg_match('/@([^@]+)@/', $line, $match);
    $check(isset($cart[$match[1]]), 'Visible link retained: ' . $match[1]);
}
$check(isset($cart['REPOPUBLIC']), 'Recursive visible repository link retained');
$records['NOTEPUBLIC']->visible = false;
Session::put('cart', []);
(new ClippingsCartWriter())->addIndividualToCart($export);
$check(!isset(Session::get('cart')[$tree->name()]['NOTEPUBLIC']), 'Hidden target excluded even for visible link');
$export->visible = false;
Session::put('cart', []);
(new ClippingsCartWriter())->addIndividualToCart($export);
$check(Session::get('cart') === [], 'Private export origin excluded');
$export->visible = true;
$tree->role = 'admin';
Session::put('cart', []);
(new ClippingsCartWriter())->addIndividualToCart($export);
$check(isset(Session::get('cart')[$tree->name()]['NOTESECRET']), 'Authorized manager retains restricted links');
$tree->role = 'none';

// Exercise the real POST handler up to, but never into, family calculation.
$collectionClass = (new ReflectionMethod(TreeService::class, 'all'))->getReturnType()->getName();
eval('class PrivacyTreeService extends \\Fisharebest\\Webtrees\\Services\\TreeService {
    public function all(): \\' . $collectionClass . ' { global $tree; return new \\' . $collectionClass . '([$tree->name() => $tree]); }
}');
Registry::container()->set(TreeService::class, (new ReflectionClass(PrivacyTreeService::class))->newInstanceWithoutConstructor());
class PrivacyModule extends ExtendedFamilyTabModule {
    public bool $calculated = false;
    public function getExtendedFamily(Individual $proband, ?array $selectedFamilyParts = null): object { $this->calculated = true; throw new LogicException('Authorized fixture reached calculation'); }
}
$module = new PrivacyModule();
$module->setName('privacy-fixture');
$accessRow = (object) ['module_name' => $module->name(), 'interface' => Fisharebest\Webtrees\Module\ModuleTabInterface::class, 'access_level' => 0];
Registry::cache()->array()->remember('module-privacy-' . $tree->id(), static fn () => new $collectionClass([$accessRow]));
$deniedClass = class_exists('Fisharebest\\Webtrees\\Http\\Exceptions\\HttpForbiddenException') ? 'Fisharebest\\Webtrees\\Http\\Exceptions\\HttpForbiddenException' : 'Fisharebest\\Webtrees\\Http\\Exceptions\\HttpAccessDeniedException';
$request = (new Nyholm\Psr7\ServerRequest('POST', '/module'))->withAttribute('user', new GuestUser())->withAttribute('tree', $tree)->withParsedBody(['tree' => $tree->name(), 'xref' => 'IPUBLIC', 'return_url' => '/test']);
Session::put('cart', []);
try {
    $module->postClippingsCartAction($request);
    throw new RuntimeException('Restricted module action was not denied');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Core HTTP 403 exception returned');
    $check(!$module->calculated && Session::get('cart') === [], 'Denied action has no calculation or cart side effects');
}
foreach (['getPrintAction', 'postFamilyPartSelectionAction'] as $action) {
    try {
        $module->$action($request->withQueryParams(['xref' => 'IPUBLIC']));
        throw new RuntimeException('Restricted action was not denied: ' . $action);
    } catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Core HTTP 403 exception returned');
        $check(!$module->calculated, 'Shared permission check protects ' . $action);
    }
}
$accessRow->access_level = WebtreesCompatibility::accessLevelValue(Auth::accessLevel($tree));
$request = $request->withParsedBody(['tree' => $tree->name(), 'xref' => 'IPRIVATE', 'return_url' => '/test']);
try {
    $module->postClippingsCartAction($request);
    throw new RuntimeException('Private proband was not denied');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'Core HTTP 403 exception returned');
    $check(!$module->calculated && Session::get('cart') === [], 'Private proband has no calculation or cart side effects');
}
$request = $request->withParsedBody(['tree' => $tree->name(), 'xref' => 'IPUBLIC', 'return_url' => '/test']);
try {
    $module->postClippingsCartAction($request);
} catch (LogicException $exception) {
    $check($module->calculated && $exception->getMessage() === 'Authorized fixture reached calculation', 'Authorized module action still reaches family calculation');
}

$render = static function (string $file, array $variables): string {
    extract($variables);
    ob_start();
    require __DIR__ . '/../resources/views/' . $file;
    return ob_get_clean();
};
$entry = (object) ['family' => $family, 'familyStatus' => 'Partnership', 'referencePersons' => [1 => $hiddenName]];
$html = $render('partials/family-part-renderers/grouped-headings/family-reference.phtml', ['entry' => $entry, 'group' => (object) ['groupName' => 'Parents of stepparents'], 'propName' => 'grandparents', 'indi' => $public, 'prev_id' => '', 'prev_id1' => '', 'i' => 1]);
$check(!str_contains($html, 'Restricted') && !str_contains($html, 'name-bearing-slug'), 'Actual family-heading template redacts names and URLs');
$check(str_contains($html, 'Visible') && str_contains($html, 'Private'), 'Actual family heading retains public spouse and redaction');
// Core title labels are standalone fragments, never inserted into "siblings of Father".
foreach (['uncles_and_aunts' => 'Father', 'grandaunts_uncles' => 'Grandfather'] as $part => $role) {
    foreach ([true, false] as $familyVisible) {
        $family->visible = $familyVisible;
        $heading = $render('partials/family-part-renderers/grouped-headings/family-reference.phtml', [
            'entry' => (object) ['family' => $family, 'familyStatus' => 'Partnership',
                'referencePersons' => [1 => $public]],
            'group' => (object) ['groupName' => 'Siblings and half siblings of biological parents'],
            'propName' => $part, 'indi' => $public, 'prev_id' => '', 'prev_id1' => '', 'i' => 1,
        ]);
        $check(str_contains($heading, '<h5>' . $role . ':'), 'Reference role starts its own label');
        $check(str_contains($heading, ' — Full siblings<br>'), 'Sibling group is a separate heading fragment');
        $check(!str_contains($heading, 'Restricted'), 'Reworded heading retains privacy protection');
    }
}
$family->visible = true;
// Children-in-law headings belong to each family connection, never to the
// visibility-dependent person box. Both tab and print use these same partials.
$marriage = $records['F343M'] = new PrivacyFamily('F343M', "0 @F343M@ FAM\n1 HUSB @IPUBLIC@\n1 MARR", null, $tree);
$divorce = $records['F343D'] = new PrivacyFamily('F343D', "0 @F343D@ FAM\n1 HUSB @IPUBLIC@\n1 DIV", null, $tree);
$unknown = $records['F343U'] = new PrivacyFamily('F343U', "0 @F343U@ FAM\n1 HUSB @IPUBLIC@", null, $tree);
$restrictedType = $records['F343R'] = new PrivacyFamily('F343R', "0 @F343R@ FAM\n1 HUSB @IPUBLIC@\n1 MARR\n2 RESN confidential", null, $tree);
$renderHeadings = static function (array $families, Individual $child) use ($public): string {
    $coreLabels = PersonLabels::coreRelationshipLabels();
    $group = (object) ['groupName' => 'Partners of biological children'];
    $prev_id = -1;
    ob_start();
    foreach ($families as $family) {
        $entry = (object) ['family' => $family, 'familyStatus' => 'Partnership', 'referencePersons' => [1 => $child], 'individual' => $public];
        require __DIR__ . '/../resources/views/partials/family-part-renderers/grouped-headings/children-in-law.phtml';
    }
    return ob_get_clean();
};
$headings = $renderHeadings([$marriage, $marriage, $divorce], $public);
$check(substr_count($headings, '<h5>') === 2, 'Multiple partnerships get distinct headings; same family not repeated');
$check(str_contains($headings, 'Marriage') && str_contains($headings, 'Marriage — divorced'), 'Family types appear in the associated headings');
$unknownHeading = $renderHeadings([$unknown], $public);
$check(!str_contains($unknownHeading, 'Partnership') && str_contains($unknownHeading, 'Connection — relationship type unknown'), 'Missing type is not interpreted as an unmarried partnership');
$check(!str_contains($renderHeadings([$restrictedType], $public), 'Marriage'), 'Confidential family type omitted from heading');
$marriage->visible = false;
$check(!str_contains($renderHeadings([$marriage], $public), 'Marriage'), 'Private family supplies no type');
$tree->role = 'admin';
$check(str_contains($renderHeadings([$restrictedType], $public), 'Marriage'), 'Manager can see authorized family type');
$tree->role = 'none';
$marriage->visible = true;
$check(!str_contains($renderHeadings([$marriage], $hiddenName), 'Restricted'), 'Heading continues to redact restricted child name');
$boxVariables = ['indi' => $hidden, 'i' => 1, 'entry' => (object) ['familyStatus' => 'Marriage'], 'extfam_obj' => (object) ['config' => (object) ['showLabels' => true]]];
$privateBox = $render('partials/person-box.phtml', $boxVariables + ['propName' => 'children_in_law']);
$otherBox = $render('partials/person-box.phtml', $boxVariables + ['propName' => 'siblings']);
$check($privateBox === $otherBox, 'Private children-in-law use the standard person box');
$check(!str_contains($privateBox, 'hh_extended_family_label_box'), 'Private children-in-law have no relationship-type badge');
echo $checks . " privacy and family-heading checks passed\n";
