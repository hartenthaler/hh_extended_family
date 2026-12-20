<?php

declare(strict_types=1);

// php -d extension=pdo_sqlite tests/gov-places.php /path/to/webtrees
require __DIR__ . '/family-events.php';

use Fisharebest\Webtrees\Fact;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceDisplayConfig;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Places\GovPlaces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Places\GovProvider;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Places\VisibilityPolicy;

$provider = new class implements GovProvider {
    public array $calls = [];
    public function available(): bool { return true; }
    public function hierarchies(string $id, array $period): array {
        $this->calls[] = [$id, $period];
        return [['label' => 'Town, State', 'period' => $period, 'modified' => false]];
    }
};
$options = ['place_gov_historical' => true, 'place_gov_current' => true];
$reader = new GovPlaces(new VisibilityPolicy($tree), $provider, $options);
$event = new Fact("1 MARR\n2 DATE 1900\n2 PLAC Old town\n3 _GOV TOWN_123", $familyEvents, 'gov-test');
$rows = $reader->read($event);
$check(count($rows) === 2 && count($provider->calls) === 2, 'Historical and current GOV rows are separate');
$check($provider->calls[0][0] === 'TOWN_123' && $provider->calls[0][1] !== $provider->calls[1][1],
    'Only the public GOV identifier and distinct date intervals reach the provider');
$open = new Fact("1 MARR\n2 DATE BEF 1900\n2 PLAC Old town\n3 _GOV TOWN_123", $familyEvents, 'gov-open');
$before = count($provider->calls);
$openRows = $reader->read($open);
$check(count($provider->calls) === $before + 1 && str_contains($openRows[0]['label'], 'could not be determined'),
    'An open historical date is not silently replaced by today');
$compactProvider = new class implements GovProvider {
    public function available(): bool { return true; }
    public function hierarchies(string $id, array $period): array {
        if ($period !== \Hartenthaler\Webtrees\Module\ExtendedFamily\Places\PlacePeriod::today()) return [];
        return array_map(static fn ($label) => ['label' => $label, 'period' => $period, 'modified' => false], [
            'Bondorf, Bad Saulgau, Bad Saulgau, Sigmaringen, Deutschland',
            'Bondorf, Bad Saulgau, Sigmaringen, Deutschland',
            'Bondorf, Andere Verwaltung, Deutschland',
        ]);
    }
};
$compactRows = (new GovPlaces(new VisibilityPolicy($tree), $compactProvider, $options))->read($event);
$check(count($compactRows) === 3 && $compactRows[0]['origins'] === []
    && $compactRows[0]['label'] === 'The GOV hierarchy is not available at the event date.'
    && $compactRows[1]['label'] === 'Bondorf, Bad Saulgau, Sigmaringen, Deutschland'
    && $compactRows[2]['label'] === 'Bondorf, Andere Verwaltung, Deutschland',
    'Unavailable historical GOV and equivalent current variants are compacted without losing different alternatives');
$currentRows = (new GovPlaces(new VisibilityPolicy($tree), $compactProvider,
    ['place_gov_current' => true]))->read($event);
$check(count($currentRows) === 3, 'A current-only GOV selection retains all original alternatives');
$bothProvider = new class implements GovProvider {
    public function available(): bool { return true; }
    public function hierarchies(string $id, array $period): array {
        $labels = $period === \Hartenthaler\Webtrees\Module\ExtendedFamily\Places\PlacePeriod::today()
            ? ['Ennetach, Mengen, Mengen, Sigmaringen', 'Ennetach, Mengen, Sigmaringen', 'Ennetach, Other, Sigmaringen']
            : ['Ennetach, Saulgau, Württemberg'];
        return array_map(static fn ($label) => ['label' => $label, 'period' => $period, 'modified' => false], $labels);
    }
};
$bothRows = (new GovPlaces(new VisibilityPolicy($tree), $bothProvider, $options))->read($event);
$check(count($bothRows) === 3 && $bothRows[0]['label'] === 'Ennetach, Saulgau, Württemberg'
    && $bothRows[1]['label'] === 'Ennetach, Mengen, Sigmaringen'
    && $bothRows[2]['label'] === 'Ennetach, Other, Sigmaringen',
    'Equivalent current GOV paths are compacted even when the historical hierarchy is available');
$privateGov = new Fact("1 MARR\n2 DATE 1900\n2 PLAC Old town\n3 _GOV SECRET_123\n4 RESN confidential", $familyEvents, 'gov-private');
$before = count($provider->calls);
$reader->read($privateGov);
$check(count($provider->calls) === $before, 'A restricted GOV identifier is never sent to the provider');
$config = new PlaceDisplayConfig([PlaceDisplayConfig::SOURCE_GOV_HISTORICAL], 0, 'events-fixture');
$html = ExtendedFamilySupport::eventDetailsSummary($event, $config);
$check(str_contains($html, 'module=events-fixture') && !str_contains($html, 'Old town'),
    'Family details request GOV without displaying unselected PLAC');
$modal = view('events-fixture::modals/family-events', [
    'family' => $familyEvents, 'events' => [$event], 'children' => [],
    'presenter' => $selector, 'baptismPriority' => 'CHR',
    'useBaptismFallback' => false, 'placeDisplay' => $config,
]);
$check(str_contains($modal, 'data-gov-url=') && !str_contains($modal, 'Old town'),
    'The actual family modal obeys the selected GOV-only source');
$both = ExtendedFamilySupport::eventDetailsSummary($event,
    new PlaceDisplayConfig([PlaceDisplayConfig::SOURCE_PLAC, PlaceDisplayConfig::SOURCE_GOV_CURRENT], 0, 'events-fixture'));
$check(str_contains($both, 'Old town') && str_contains($both, 'data-gov-url='),
    'Recorded PLAC and GOV can be selected together');
$localOnly = ExtendedFamilySupport::eventDetailsSummary($event,
    new PlaceDisplayConfig([PlaceDisplayConfig::SOURCE_LOC_CURRENT]));
$check(!str_contains($localOnly, 'Old town') && !str_contains($localOnly, ' — '),
    'An unavailable selected source does not leak PLAC or leave a dangling separator');
$eventsModule->setPreference('place_display_sources', 'gov_historical,gov_current');
$familyFact = $familyEvents->facts(['MARR'])->first();
$request = $eventRequest->withQueryParams(['xref' => 'F317', 'type' => 'family', 'fact' => $familyFact->id()]);
$response = $eventsModule->getGovPlaceAction($request);
$check($response->getStatusCode() === 200 && str_contains($response->getHeaderLine('Cache-Control'), 'no-store'),
    'Family GOV requests enforce private responses');
$familyEvents->visible = false;
try {
    $eventsModule->getGovPlaceAction($request);
    throw new RuntimeException('Private family GOV request should fail');
} catch (Throwable $exception) {
    $check($exception instanceof $deniedClass, 'GOV requests cannot bypass family privacy');
}
$familyEvents->visible = true;
if (isset($argv[2])) {
    file_put_contents($argv[2], json_encode(['person' => $html, 'dialog' => $modal], JSON_THROW_ON_ERROR));
}
echo "GOV place source checks passed\n";
