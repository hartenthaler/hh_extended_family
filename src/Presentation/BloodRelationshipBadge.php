<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\BloodRelationships;

/** A positive person-level finding, independent of the family part's generalization. */
final class BloodRelationshipBadge
{
    public static function render(Individual $person, object $context, string $familyPart = ''): string
    {
        $relationships = $context->bloodRelationships ?? null;
        if (!($context->config->showBloodRelationships ?? false) || !$relationships instanceof BloodRelationships
            || !$relationships->isEstablished($person)) {
            return '';
        }
        $coefficient = $context->config->familyPartParameters[$familyPart]['relationshipCoefficient'] ?? null;
        $exception = $coefficient !== null && (float) $coefficient === 0.0 && $familyPart !== 'godparents_witnesses';
        $label = $exception
            ? I18N::translate('Also biologically related')
            : I18N::translate('Biologically related');
        $description = $exception
            ? I18N::translate('This person is also biologically related to the proband. This additional connection is based on the recorded family relationships.')
            : I18N::translate('A biological relationship with the proband is established by genealogical research.');
        return '<span class="hh_extended_family_label_box hh-blood-relationship" title="' . e($description)
            . '">' . e($label) . '</span>';
    }
}
