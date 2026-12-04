<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Associations;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Registry;

/** Use webtrees labels for standard roles and literal module translations for supported custom roles. */
final class AssociationLabels
{
    public function event(string $recordType, string $eventTag): string
    {
        if ($eventTag === '') {
            return I18N::translate('Record');
        }

        return Registry::elementFactory()->make($recordType . ':' . $eventTag)->label();
    }

    public function role(string $role): string
    {
        $role = trim($role);

        if ($role === '') {
            return I18N::translate('Associated person');
        }

        $normalizedRole = strtolower($role);
        $normalizedRole = match ($normalizedRole) {
            '_godp' => 'godparent',
            '_witn', '_witness' => 'witness',
            '_spon', '_sponsor' => 'sponsor',
            default => $normalizedRole,
        };

        $roleValues = Registry::elementFactory()->make('INDI:ASSO:RELA')->values();

        if (isset($roleValues[$normalizedRole]) && $roleValues[$normalizedRole] !== '') {
            return $roleValues[$normalizedRole];
        }

        $customRole = preg_replace('/[\s_]+/u', ' ', $normalizedRole);
        $customLabel = match ($customRole) {
            'witness of marriage' => I18N::translateContext('Association role', 'Witness of marriage'),
            'landlord' => I18N::translateContext('Association role', 'Landlord'),
            'godmother confirmation' => I18N::translateContext('Association role', 'Godmother confirmation'),
            default => null,
        };
        if ($customLabel !== null) {
            return $customLabel;
        }

        // Known roles use the core element labels above. Unknown custom roles
        // are user data, not extractable module translation keys.
        return ucwords(str_replace('_', ' ', $normalizedRole));
    }
}
