<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Privacy;

use Fisharebest\Webtrees\I18N;
use Hartenthaler\Webtrees\Module\ExtendedFamily\PlaceDisplayConfig;

/** Optional hh_legal_notice array contract, without a dependency on that module. */
final class GovNotice
{
    public static function forPlaces(PlaceDisplayConfig $places, bool $providerEnabled): array
    {
        if (!$providerEnabled || (!$places->uses(PlaceDisplayConfig::SOURCE_GOV_HISTORICAL)
            && !$places->uses(PlaceDisplayConfig::SOURCE_GOV_CURRENT))) {
            return [];
        }
        return ['third_party_services' => [[
            'service_id' => 'gov',
            'name' => 'GOV',
            'url' => 'https://gov.genealogy.net/',
            'privacy_url' => 'https://www.compgen.de/datenschutzerklaerung/',
            'country' => 'Germany',
            'description' => I18N::translate('When GOV place hierarchies are enabled, the server retrieves public place objects through GOV4Webtrees and its cache to display places for visible events. Personal names, record identifiers and event dates are not sent to GOV. The visitor’s browser does not contact GOV for these lookups.'),
            'data' => [I18N::translate('Public GOV place identifiers, server IP address and technical request metadata')],
        ]]];
    }
}
