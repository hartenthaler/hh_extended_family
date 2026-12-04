<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Associations;

/** One association in the already privacy-filtered GEDCOM of an origin record. */
final class AssociationReference
{
    public function __construct(
        public readonly string $value,
        public readonly string $role,
        public readonly string $eventTag,
        public readonly string $sourceTag,
    ) {
    }

    public function requiresLinkedPerson(): bool
    {
        return in_array($this->sourceTag, ['ASSO', '_ASSO'], true);
    }
}
