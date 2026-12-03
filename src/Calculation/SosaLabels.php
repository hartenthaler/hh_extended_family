<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Family;
use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyConfig;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyFilterResult;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilyProband;
use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;

/** Assign and cache SOSA numbers for the selected biological ancestors. */
final class SosaLabels
{
    private array $sosaNumbers = [];

    public function __construct(
        private readonly ExtendedFamilyProband $proband,
        private readonly ExtendedFamilyConfig $config,
        private readonly BiologicalFamilyLinks $biologicalFamilyLinks,
        private readonly FamilyRecords $familyRecords,
    ) {
    }

    /**
     * Add SOSA labels to biological ancestors in one filtered result.
     *
     * @param ExtendedFamilyFilterResult $extendedFamily
     * @return void
     */
    public function addSosaLabels(ExtendedFamilyFilterResult $extendedFamily): void
    {
        if (!$this->config->showSosaNumbers) {
            return;
        }

        $sosaNumbers = $this->sosaNumbers();

        foreach ($this->familyRecords->collectGroupEntries($extendedFamily) as $entry) {
            $xref = $entry->individual->xref();

            if (isset($sosaNumbers[$xref])) {
                $entry->sosaLabels[] = ExtendedFamilySupport::generateSosaLabel($sosaNumbers[$xref]);
            }
        }
    }

    /**
     * SOSA numbers for the proband and biological ancestors shown by this module.
     *
     * @return array<string,array<int,int>>
     */
    private function sosaNumbers(): array
    {
        if ($this->sosaNumbers !== []) {
            return $this->sosaNumbers;
        }

        $ancestors = [1 => $this->proband->indi];
        $queue = [1];
        $max = 2 ** 3;

        while ($queue !== []) {
            $sosaNumber = array_shift($queue);
            $individual = $ancestors[$sosaNumber];
            $this->sosaNumbers[$individual->xref()][] = $sosaNumber;

            if ($sosaNumber >= $max) {
                continue;
            }

            $family = $this->biologicalFamilyLinks->biologicalChildFamily($individual);

            if ($family instanceof Family) {
                if ($family->husband() instanceof Individual) {
                    $ancestors[$sosaNumber * 2] = $family->husband();
                    $queue[] = $sosaNumber * 2;
                }

                if ($family->wife() instanceof Individual) {
                    $ancestors[$sosaNumber * 2 + 1] = $family->wife();
                    $queue[] = $sosaNumber * 2 + 1;
                }
            }
        }

        foreach ($this->sosaNumbers as &$numbers) {
            sort($numbers);
        }

        return $this->sosaNumbers;
    }
}
