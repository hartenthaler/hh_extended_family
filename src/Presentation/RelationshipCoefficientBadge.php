<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\RelationshipCoefficients;

final class RelationshipCoefficientBadge
{
    public static function render(Individual $person, object $context, string $module = '', string $part = ''): string
    {
        $service = self::service($context);
        if ($service === null || $person->xref() === $context->proband->indi->xref()) {
            return '';
        }
        $result = $service->between($person);
        if ($result->status === 'unknown_person' || ($result->status === 'complete' && $result->relationship <= 0)) {
            return '';
        }
        $reference = ($context->config->showParameters ?? false) && $part !== 'godparents_witnesses'
            ? ($context->config->familyPartParameters[$part]['relationshipCoefficient'] ?? null) : null;
        if (($context->config->relationshipCoefficientDisplay ?? 'always') === 'different'
            && $reference !== null && $result->status === 'complete'
            && CoefficientFormatter::percentage($result->relationship)
                === CoefficientFormatter::percentage((float) $reference)) {
            return '';
        }
        $label = $result->status === 'complete'
            ? I18N::translate('Coefficient: %s', CoefficientFormatter::percentage($result->relationship))
            : I18N::translate('Coefficient unavailable');
        $label = e($label);
        return '<span class="hh_extended_family_label_box hh-relationship-coefficient">'
            . self::link($person, $context, $module, $label, CoefficientFormatter::description($result)) . '</span>';
    }

    public static function summary(object $context, string $module = ''): string
    {
        $service = self::service($context);
        if ($service === null) {
            return '';
        }
        $proband = $context->proband->indi;
        $result = $service->between($proband);
        if ($result->status !== 'complete' || $result->inbreedingProband <= 0) {
            return '';
        }
        $text = I18N::translate('Inbreeding coefficient of the proband') . ': '
            . CoefficientFormatter::percentage($result->inbreedingProband);
        return '<p>' . self::link($proband, $context, $module, e($text),
            CoefficientFormatter::explanation()) . '</p>';
    }

    private static function service(object $context): ?RelationshipCoefficients
    {
        $service = $context->relationshipCoefficients ?? null;
        return ($context->config->showRelationshipCoefficients ?? false)
            && ($context->config->relationshipCoefficientDisplay ?? 'always') !== 'never'
            && $service instanceof RelationshipCoefficients ? $service : null;
    }

    private static function link(
        Individual $person, object $context, string $module, string $label, string $description
    ): string {
        if ($module === '') {
            return '<span title="' . e($description) . '">' . $label . '</span>';
        }
        $url = route('module', ['module' => $module, 'action' => 'RelationshipCoefficient',
            'tree' => $person->tree()->name(), 'proband' => $context->proband->indi->xref(), 'xref' => $person->xref()]);
        return '<button type="button" class="btn btn-link p-0 d-print-none" data-hh-coefficient-tooltip '
            . 'data-bs-toggle="modal" data-bs-target="#wt-ajax-modal" data-wt-href="' . e($url)
            . '" title="' . e($description) . '" aria-label="' . e($description) . '">' . $label . '</button>'
            . '<span class="d-none d-print-inline">' . $label . '</span>';
    }
}
