<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Places;

use Cissee\Webtrees\Module\Gov4Webtrees\Gov4WebtreesModule;
use Fisharebest\Webtrees\Module\ModuleCustomInterface;
use Fisharebest\Webtrees\Registry;
use Fisharebest\Webtrees\Services\ModuleService;
use Fisharebest\Webtrees\Tree;
use GuzzleHttp\Client;
use Throwable;

/** Enabled optional GOV4Webtrees integration; no calls while preparing chart data. */
final class VestaGovProvider implements GovProvider
{
    private ?VestaGovBridge $bridge = null;
    /** @var array<string,list<array{label:string,period:array{int,int},modified:bool}>> */
    private array $cache = [];

    public function __construct(Tree $tree)
    {
        try {
            $this->connect($tree);
        } catch (Throwable) {
            $this->bridge = null; // Optional provider incompatibilities leave local sources available.
        }
    }

    private function connect(Tree $tree): void
    {
        $module = self::enabledModule();
        if ($module === null) {
            return;
        }
        // Limit only this request's client, never change the provider's global settings.
        $copy = clone $module;
        $copy->guzzleClient = new Client(array_replace($module->guzzleClient->getConfig(),
            ['timeout' => 2.0, 'connect_timeout' => 1.0]));
        $this->bridge = new VestaGovBridge($copy, $tree);
        $this->bridge->setDeadline(microtime(true) + 6.0);
    }

    /** Configuration-only check: no tree, bridge, HTTP client or GOV lookup is created. */
    public static function enabled(): bool
    {
        return self::enabledModule() !== null;
    }

    private static function enabledModule(): ?Gov4WebtreesModule
    {
        try {
            if (!class_exists(Gov4WebtreesModule::class) || !class_exists(Client::class)
                || !class_exists(\Fisharebest\Localization\Locale::class)) {
                return null;
            }
            $modules = Registry::container()->get(ModuleService::class)->findByInterface(ModuleCustomInterface::class);
            foreach ($modules as $module) {
                if ($module instanceof Gov4WebtreesModule && $module->isEnabled()) {
                    return $module;
                }
            }
        } catch (Throwable) {
            // An absent or incompatible optional provider cannot supply this service.
        }
        return null;
    }

    public function available(): bool
    {
        return $this->bridge !== null;
    }

    public function hierarchies(string $id, array $period): array
    {
        $key = $id . ':' . implode(':', $period);
        return $this->cache[$key] ??= $this->bridge?->lookup($id, $period) ?? [];
    }
}
