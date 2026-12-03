<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships;

use Fisharebest\Webtrees\I18N;

/** A display result for one FAM, never a person's current marital status. */
final class RelationshipStatus
{
    /**
     * @param list<string> $children Visible, documented parentage types.
     * @param list<array{type:string,min:?int,max:?int}> $history Visible evidence only.
     */
    public function __construct(
        public readonly string $kind = 'unknown',
        public readonly string $outcome = '',
        public readonly array $children = [],
        public readonly array $history = [],
    ) {
    }

    public function label(): string
    {
        $label = match ($this->kind . ':' . $this->outcome) {
            'marriage:divorced' => I18N::translateContext('Family relationship status', 'Marriage — divorced'),
            'marriage:annulled' => I18N::translateContext('Family relationship status', 'Annulled marriage'),
            'marriage:death' => I18N::translateContext('Family relationship status', 'Marriage — ended by death'),
            'marriage:remarried' => I18N::translateContext(
                'Family relationship status',
                'Marriage — remarried to each other'
            ),
            'marriage:unclear' => I18N::translateContext('Family relationship status', 'Marriage — course unclear'),
            'marriage:separated' => I18N::translateContext('Family relationship status', 'Marriage — separated'),
            'marriage:divorce-filed' => I18N::translateContext(
                'Family relationship status',
                'Marriage — divorce filed'
            ),
            'partnership:ended' => I18N::translateContext(
                'Family relationship status',
                'Non-marital partnership — ended'
            ),
            default => match ($this->kind) {
                'marriage' => I18N::translateContext('Family relationship status', 'Marriage'),
                'engagement' => I18N::translateContext('Family relationship status', 'Engagement'),
                'partnership' => I18N::translateContext('Family relationship status', 'Non-marital partnership'),
                'parents' => I18N::translateContext(
                    'Family relationship status',
                    'Parental connection — marital status unknown'
                ),
                'unclear' => I18N::translateContext('Family relationship status', 'Connection — status unclear'),
                default => I18N::translateContext(
                    'Family relationship status',
                    'Connection — relationship type unknown'
                ),
            },
        };
        $details = [];
        foreach ($this->children as $type) {
            $details[] = match ($type) {
                'birth' => I18N::translateContext('Family relationship children', 'with shared biological children'),
                'adopted' => I18N::translateContext('Family relationship children', 'with shared adopted children'),
                'foster' => I18N::translateContext('Family relationship children', 'with shared foster children'),
                'rada' => I18N::translateContext('Family relationship children', 'with shared rada children'),
                'none' => I18N::translateContext('Family relationship children', 'without shared children'),
                default => I18N::translateContext(
                    'Family relationship children',
                    'with shared children — parentage unspecified'
                ),
            };
        }
        return $label . ($details === [] ? '' : '; ' . implode('; ', $details));
    }
}
