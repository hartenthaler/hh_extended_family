<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

/** Complete only for the supplied authorised pedigree, never for unknown ancestry. */
final class PedigreeCoefficientResult
{
    private function __construct(
        public readonly string $status,
        public readonly ?float $relationship,
        public readonly ?float $kinship,
        public readonly ?float $inbreedingProband,
        public readonly ?float $inbreedingPerson,
    ) {
    }

    public static function complete(float $kinship, float $probandF, float $personF): self
    {
        return new self(
            'complete',
            2 * $kinship / sqrt((1 + $probandF) * (1 + $personF)),
            $kinship,
            $probandF,
            $personF,
        );
    }

    public static function unavailable(string $reason): self
    {
        return new self($reason, null, null, null, null);
    }
}
