<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Fisharebest\Webtrees\Cache;
use Fisharebest\Webtrees\Contracts\CacheFactoryInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

// Copyright (C) 2026 Hermann Hartenthaler
// SPDX-License-Identifier: GPL-3.0-or-later

/** Isolate in-memory record/privacy decisions without creating filesystem cache collectors. */
final readonly class RequestCache implements CacheFactoryInterface
{
    private ArrayAdapter $adapter;

    public function __construct(private CacheFactoryInterface $original)
    {
        $this->adapter = new ArrayAdapter(0, false);
    }

    public function array(): Cache
    {
        return new Cache($this->adapter);
    }

    public function file(): Cache
    {
        return $this->original->file();
    }
}
