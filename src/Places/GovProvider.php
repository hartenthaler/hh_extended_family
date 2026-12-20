<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

/** Optional boundary. Only public place identifiers reach the provider's object cache/network. */
interface GovProvider
{
    public function available(): bool;

    /** @param array{int,int} $period Inclusive Julian-day interval, evaluated locally.
     *  @return list<array{label:string,period:array{int,int},modified:bool}>
     */
    public function hierarchies(string $id, array $period): array;
}
