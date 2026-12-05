<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Dna\DnaSupport;

final class DnaSupportBadge
{
    public static function render(
        Individual $person, object $context, string $module = '', string $familyPart = ''
    ): string
    {
        $support = $context->dnaSupport ?? null;
        if ($module === '' || !($context->config->showBloodRelationships ?? false)
            || !$support instanceof DnaSupport || ($report = $support->forPerson($person)) === null) {
            return '';
        }
        $level = $report['level'];
        $coefficient = $context->config->familyPartParameters[$familyPart]['relationshipCoefficient'] ?? null;
        $exception = $coefficient !== null && (float) $coefficient === 0.0 && $familyPart !== 'godparents_witnesses';
        $label = $exception ? I18N::translate('DNA-supported connection — exception')
            : I18N::translate('DNA-supported connection');
        $description = $label . ': ' . self::levelName($level);
        $url = route('module', ['module' => $module, 'action' => 'DnaSupport',
            'tree' => $person->tree()->name(), 'proband' => $context->proband->indi->xref(), 'xref' => $person->xref()]);
        return '<button type="button" class="btn btn-link btn-sm hh-dna-support d-print-none" '
            . 'data-dna-level="' . $level . '" data-bs-toggle="modal" data-bs-target="#wt-ajax-modal" '
            . 'data-wt-href="' . e($url) . '" title="' . e($description) . '" aria-label="' . e($description) . '">'
            . '<span class="hh-dna-helix" aria-hidden="true">' . self::helix() . '</span>'
            . '<span class="visually-hidden">' . e($description) . '</span></button>'
            . '<span class="d-none d-print-inline hh-dna-print">' . e($description) . '</span>';
    }

    public static function levelName(int $level): string
    {
        return match ($level) {
            3 => I18N::translate('Support from several distinct match groups'),
            2 => I18N::translate('Close, consistently supported path'),
            default => I18N::translate('Possible path supported by a recorded match'),
        };
    }

    private static function helix(): string
    {
        return '<svg viewBox="0 0 24 28" width="20" height="24" fill="none" stroke="currentColor" '
            . 'stroke-width="2" focusable="false"><path d="M5 1C5 10 19 18 19 27M19 1C19 10 5 18 5 27"/>'
            . '<path d="M5 3H19M7 8H17M10 13H14M8 19H16M5 25H19"/></svg>';
    }
}
