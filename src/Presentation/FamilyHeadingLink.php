<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\I18N;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Add event access to family headings without changing record-link privacy handling. */
final class FamilyHeadingLink
{
    public static function render(Family $family, ?object $context = null, string $module = ''): string
    {
        $link = ExtendedFamilySupport::recordLink($family);
        if (!($context->config->showFamilyEvents ?? false) || $module === ''
            || !($context->proband->indi ?? null) instanceof Individual
            || !$family->canShow()) {
            return $link;
        }
        $presenter = new FamilyEventsPresenter();
        if ($presenter->events($family) === [] && $presenter->children($family) === []) {
            return $link;
        }
        $url = route('module', [
            'module' => $module,
            'action' => 'FamilyEvents',
            'tree' => $family->tree()->name(),
            'xref' => $family->xref(),
            'proband' => $context->proband->indi->xref(),
        ]);
        $label = e(I18N::translate('Show family details'));
        return $link . ' <button type="button" class="btn btn-link btn-sm p-0 d-print-none '
            . 'hh-extended-family-events-button" data-bs-toggle="modal" data-bs-target="#wt-ajax-modal" '
            . 'data-wt-href="' . e($url) . '" title="' . $label . '" aria-label="' . $label . '">'
            . '<span aria-hidden="true">&#9432;</span></button>';
    }
}
