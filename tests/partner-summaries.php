<?php

declare(strict_types=1);

// php tests/partner-summaries.php /path/to/webtrees-with-vendor
// Tests composed output, not merely the presence of translated PO entries.
use Fisharebest\Webtrees\Container;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyTabModule;
use Hartenthaler\Webtrees\Module\ExtendedFamily\FamilyPartCounts;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\FamilyPartSummaryPresenter;

$core = rtrim($argv[1] ?? '', '/\\');
require $core . '/vendor/autoload.php';
require __DIR__ . '/../autoload.php';
require __DIR__ . '/../src/ExtendedFamilyTabModule.php';
Registry::container(new Container());
Registry::cache(new Fisharebest\Webtrees\Factories\CacheFactory());
$module = new ExtendedFamilyTabModule();
$module->setName('partner-summary-fixture');
$module->setEnabled(true);
$languages = [$module];
foreach (glob($core . '/app/Module/Language*.php') as $file) {
    $class = 'Fisharebest\\Webtrees\\Module\\' . basename($file, '.php');
    $reflection = new ReflectionClass($class);
    if ($reflection->isInstantiable() && ($reflection->getConstructor()?->getNumberOfRequiredParameters() ?? 0) === 0) {
        $languages[] = new $class();
    }
}
$collection = (new ReflectionMethod(ModuleService::class, 'all'))->getReturnType()->getName();
Registry::cache()->array()->remember('all-modules', static fn () => new $collection($languages));
$checks = 0;
$presenter = new FamilyPartSummaryPresenter();
$proband = new class {
    public string $gender = 'M';
    public function sex(): string { return $this->gender; }
};
$extfam = (object) ['proband' => (object) ['indi' => $proband]];
$distant = new class {
    public function fullName(): string { return 'DISTANT'; }
};
$chains = (object) ['chainsCount' => 2, 'longestChainCount' => 5, 'mostDistantPartner' => $distant];
$english = '/\bhas\b|\brecorded\b|\bincluding\b|\bin total\b|\bThere are\b|\bThe longest branch\b/u';
$languageCodes = array_map(static fn (string $po): string => basename($po, '.po'), glob(__DIR__ . '/../resources/lang/*.po'));
foreach ($languageCodes as $language) {
    I18N::init($language);
    $languageChecks = 0;
    foreach (['M', 'F', 'U'] as $gender) {
        $proband->gender = $gender;
        foreach ([0, 1, 2, 5] as $female) {
            foreach ([0, 1, 2, 5] as $male) {
                foreach ([0, 1, 2, 5] as $other) {
                    if ($female + $male + $other === 0) {
                        continue;
                    }
                    $counts = new FamilyPartCounts();
                    $counts->femaleCount = $female;
                    $counts->maleCount = $male;
                    $counts->otherSexCount = $other;
                    $counts->allCount = $female + $male + $other;
                    $part = (object) ['counts' => $counts, 'chains' => $chains, 'pfemaleCount' => $female, 'pmaleCount' => $male, 'popmaleCount' => $male, 'popfemaleCount' => $female, 'pCount' => $female + $male, 'popCount' => $other];
                    $filter = (object) ['efp' => (object) ['partners' => $part, 'partner_chains' => $part]];
                    foreach (['partners', 'partner_chains'] as $familyPart) {
                        foreach ($familyPart === 'partners' ? [0, 1] : ['all', 'M', 'Y'] as $variant) {
                            if ($familyPart === 'partners') {
                                $part->popCount = $variant;
                            }
                            $lines = $presenter->summaryLines($extfam, $filter, $familyPart === 'partners' ? 'all' : $variant, $familyPart, 'PROBAND');
                            $text = implode(' ', $lines);
                            if ($text === '' || preg_match($english, $text) || preg_match('/%(?:\d+\$)?[sd]/', $text)) {
                                throw new RuntimeException($language . '/' . $familyPart . ': untranslated or unformatted output: ' . $text);
                            }
                            ++$checks;
                            ++$languageChecks;
                        }
                    }
                }
            }
        }
    }
    echo $language . ': ' . $languageChecks . " composed summaries passed\n";
}

// Issue #347: network totals describe people, not direct partners of the proband.
$networkExamples = [
    'en-US' => [
        'Jean has 3 male persons and 2 female persons in this partner network recorded '
            . '(5 in total, including Jean).',
        'There are 3 branches in the partner network.',
    ],
    'de' => [
        'Für Jean sind 3 männliche Personen und 2 weibliche Personen in diesem Partnernetzwerk verzeichnet '
            . '(insgesamt 5, einschließlich Jean).',
        'Es gibt 3 Zweige im Partnernetzwerk.',
    ],
    'nl' => [
        'Voor Jean zijn 3 mannelijke personen en 2 vrouwelijke personen in dit partnernetwerk geregistreerd '
            . '(5 in totaal, inclusief Jean).',
        'Er zijn 3 takken in het partnernetwerk.',
    ],
];
foreach ($networkExamples as $language => [$expected, $branch]) {
    I18N::init($language);
    $proband->gender = 'M';
    $networkCounts = new FamilyPartCounts(maleCount: 3, femaleCount: 2, allCount: 5);
    $networkPart = (object) ['counts' => $networkCounts, 'chains' => (object) [
        'chainsCount' => 3, 'longestChainCount' => 5, 'mostDistantPartner' => $distant,
    ]];
    $networkFilter = (object) ['efp' => (object) ['partner_chains' => $networkPart]];
    $lines = $presenter->summaryLines($extfam, $networkFilter, 'all', 'partner_chains', 'Jean');
    if ($lines[0] !== $expected || !str_starts_with($lines[1], $branch)) {
        throw new RuntimeException('Unexpected partner-network example: ' . $language . ': ' . implode(' ', $lines));
    }
}
// webtrees 2.3 returns a backed enum for sex; inclusion wording must still identify the proband.
if (enum_exists('Fisharebest\\Webtrees\\Enums\\Sex')) {
    I18N::init('en-US');
    $enumProband = new class {
        public function sex(): Fisharebest\Webtrees\Enums\Sex
        {
            return Fisharebest\Webtrees\Enums\Sex::Male;
        }
    };
    $enumExtfam = (object) ['proband' => (object) ['indi' => $enumProband]];
    $lines = $presenter->summaryLines($enumExtfam, $networkFilter, 'all', 'partner_chains', 'Jean');
    if ($lines[0] !== $networkExamples['en-US'][0]) {
        throw new RuntimeException('Proband inclusion differs for enum sex values');
    }
}
I18N::init('de');
if (Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\FamilyPartLabels::translateFamilyPart('partner_chains')
    !== 'Partnernetzwerk') {
    throw new RuntimeException('Partner-network family-part heading still uses the old terminology');
}
echo "3 exact partner-network examples passed\n";

foreach ($languageCodes as $language) {
    I18N::init($language);
    $networkPart->chains->longestChains = [
        [new Hartenthaler\Webtrees\Module\ExtendedFamily\PartnerChainPerson('5', true, 'END_A', '', 'IEND_A')],
        [new Hartenthaler\Webtrees\Module\ExtendedFamily\PartnerChainPerson('5', true, 'END_B', '', 'IEND_B')],
    ];
    $networkFilter->efp->partner_chains = $networkPart;
    $text = implode(' ', $presenter->summaryLines($extfam, $networkFilter, 'all', 'partner_chains', 'Jean'));
    if (!str_contains($text, 'END_A') || !str_contains($text, 'END_B') || preg_match($english, $text)) {
        throw new RuntimeException('Tied partner-network branches are missing or untranslated in ' . $language);
    }
    $text = implode(' ', $presenter->summaryLines($extfam, $networkFilter, 'only_F', 'partner_chains', 'Jean'));
    if (str_contains($text, 'END_A') || str_contains($text, 'END_B') || preg_match($english, $text)) {
        throw new RuntimeException('Filtered tied-branch summary is untranslated or exposes names in ' . $language);
    }
}
echo "30 translated tied-branch summary checks passed\n";

// Exact user-reported case, including a partner of partners.
I18N::init('de');
$proband->gender = 'M';
$counts = new FamilyPartCounts();
$counts->femaleCount = 2;
$counts->maleCount = 1;
$counts->allCount = 3;
$part = (object) ['counts' => $counts, 'popCount' => 1, 'pfemaleCount' => 2, 'popmaleCount' => 1];
$filter = (object) ['efp' => (object) ['partners' => $part]];
$example = implode(' ', $presenter->summaryLines($extfam, $filter, 'all', 'partners', 'Hermann'));
if ($example !== 'Für Hermann sind 2 Partnerinnen und 1 Partner von Partnerinnen verzeichnet (insgesamt 3).') {
    throw new RuntimeException('Unexpected German example: ' . $example);
}
echo $example . "\n" . $checks . " composed summary checks passed\n";

// Group headings use a separate dispatch path from coefficient descriptions.
foreach (['Biological parents' => 'Biologische Eltern', 'Biological children' => 'Biologische Kinder'] as $source => $expected) {
    $actual = Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\FamilyPartLabels::translateGroupName($source);
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected German group heading: ' . $actual);
    }
}
echo "2 German group-heading checks passed\n";

// Every module language must translate the actual grandchildren group, not just its coefficient comment.
foreach ($languageCodes as $language) {
    I18N::init($language);
    $translated = I18N::translate('Biological grandchildren');
    $heading = Hartenthaler\Webtrees\Module\ExtendedFamily\Internationalization\FamilyPartLabels::translateGroupName(
        Hartenthaler\Webtrees\Module\ExtendedFamily\Grandchildren::GROUP_GRANDCHILDREN_BIO
    );
    if ($translated === '' || $translated === 'Biological grandchildren' || $heading !== $translated
        || html_entity_decode($heading, ENT_QUOTES | ENT_HTML5, 'UTF-8') !== $heading) {
        throw new RuntimeException('Untranslated or invalid biological-grandchildren heading in ' . $language);
    }
    if ($language === 'de' && $heading !== 'Biologische Enkelkinder') {
        throw new RuntimeException('Unexpected German biological-grandchildren heading: ' . $heading);
    }
}
echo count($languageCodes) . " biological-grandchildren group-heading checks passed\n";

// Module state labels must never replace webtrees event terminology globally.
foreach (['de' => 'Heirat', 'sk' => 'Sobáš'] as $language => $eventLabel) {
    I18N::init($language);
    if (I18N::translate('Marriage') !== $eventLabel) {
        throw new RuntimeException('Module overrides core marriage event in ' . $language);
    }
}
I18N::init('de');
$status = new Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatus('marriage', 'divorced', ['birth', 'adopted']);
if ($status->label() !== 'Ehe – geschieden; mit gemeinsamen biologischen Kindern; mit gemeinsamen Adoptivkindern') {
    throw new RuntimeException('Unexpected contextual German state label: ' . $status->label());
}
echo "3 contextual relationship translation checks passed\n";

// Additional GEDCOM association roles use contextual, extractable messages.
Registry::elementFactory(new Fisharebest\Webtrees\Factories\ElementFactory());
Registry::elementFactory()->registerTags(['INDI:ASSO:RELA' => new Fisharebest\Webtrees\Elements\RelationIsDescriptor('Role')]);
$rolePart = new Hartenthaler\Webtrees\Module\ExtendedFamily\Associations\AssociationLabels();
$roleChecks = 0;
foreach (['Witness of Marriage' => 'Trauzeuge/Trauzeugin', 'Landlord' => 'Vermieter/Vermieterin', 'Godmother Confirmation' => 'Firmpatin'] as $role => $expected) {
    foreach ([$role, strtoupper($role), str_replace(' ', '_', strtolower($role))] as $variant) {
        if ($rolePart->role($variant) !== $expected) {
            throw new RuntimeException('Unexpected German association role: ' . $variant);
        }
        ++$roleChecks;
    }
}
if ($rolePart->role('custom_role') !== 'Custom Role'
    || $rolePart->role('witness') !== I18N::translate('Witness')) {
    throw new RuntimeException('Custom role fallback or webtrees standard role changed');
}
echo ($roleChecks + 2) . " association role translation checks passed\n";
