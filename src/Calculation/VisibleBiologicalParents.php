<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation;

use Fisharebest\Webtrees\Individual;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\BiologicalParentResolver;

/** The same per-parent evidence source for phase 1, DNA paths and coefficients. */
final class VisibleBiologicalParents
{
    /** @return array{father:?Individual,mother:?Individual,ambiguous:bool,notes:list<string>} */
    public function resolve(Individual $child): array
    {
        return (new BiologicalParentResolver())->resolve($child);
    }

    /** @return array<string,Individual> */
    public function parents(Individual $child): array
    {
        $resolved = $this->resolve($child);
        $parents = [];
        foreach ([$resolved['father'], $resolved['mother']] as $parent) {
            if ($parent !== null && $parent->xref() !== $child->xref()) {
                $parents[$parent->xref()] = $parent;
            }
        }
        return $parents;
    }
}
