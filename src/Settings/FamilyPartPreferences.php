<?php

declare(strict_types=1);

namespace Hartenthaler\Webtrees\Module\ExtendedFamily\Settings;

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Module\AbstractModule;

final class FamilyPartPreferences
{
    /** Explicit old ID => current ID migrations. Never infer renames from list positions. */
    public const RENAMED_PARTS = [];

    /** @return array<string,string> */
    public static function synchronize(AbstractModule $module, array $parts): array
    {
        $saved = [];
        foreach (self::query($module->name())->select('setting_name', 'setting_value')->get() as $row) {
            $saved[$row->setting_name] = $row->setting_value;
        }
        $normalized = self::normalize($parts, $saved, self::RENAMED_PARTS);
        $changed = array_diff_assoc($normalized, $saved);
        $removed = array_diff_key($saved, $normalized);
        if ($changed !== [] || $removed !== []) {
            DB::transaction(static function () use ($module, $changed, $removed): void {
                foreach ($changed as $key => $value) {
                    $module->setPreference($key, $value);
                }
                foreach ($removed as $key => $value) {
                    $query = self::query($module->name());
                    if (method_exists(DB::class, 'attach')) {
                        $query->whereEqual('setting_name', $key)->delete();
                    } else {
                        $query->where('setting_name', '=', $key)->delete();
                    }
                }
            });
        }

        return $normalized;
    }

    /** @param array<string,string> $saved
     *  @param array<string,string> $renames
     *  @return array<string,string>
     */
    public static function normalize(array $parts, array $saved, array $renames = []): array
    {
        foreach ($renames as $old => $new) {
            if (!in_array($new, $parts, true) || in_array($old, $parts, true)) {
                throw new \InvalidArgumentException('Family-part renames must map removed IDs to current IDs');
            }
            foreach (['status-', 'select-'] as $prefix) {
                if (array_key_exists($prefix . $old, $saved) && !array_key_exists($prefix . $new, $saved)) {
                    $saved[$prefix . $new] = $saved[$prefix . $old];
                }
            }
        }
        foreach (array_keys($saved) as $key) {
            if (self::obsoleteSetting($key, $parts)) {
                unset($saved[$key]);
            }
        }
        $order = self::normalizeOrder($parts, explode(',', $saved['order'] ?? ''), $renames);
        $saved['order'] = implode(',', $order);

        return $saved;
    }

    /** @return list<string> */
    public static function normalizeOrder(array $parts, array $order, array $renames = []): array
    {
        $order = array_map(static fn (mixed $part): string => is_string($part) ? trim($part) : '', $order);
        // If both IDs exist in the saved order, keep the current ID's position.
        $current = array_fill_keys($order, true);
        $order = array_map(static fn (string $part): string => isset($renames[$part])
            ? (isset($current[$renames[$part]]) ? '' : $renames[$part]) : $part, $order);
        $order = array_values(array_unique(array_intersect($order, $parts)));
        foreach ($parts as $index => $part) {
            if (!in_array($part, $order, true)) {
                array_splice($order, self::insertionPosition($parts, $order, $index), 0, [$part]);
            }
        }

        return $order;
    }

    private static function insertionPosition(array $parts, array $order, int $index): int
    {
        for ($previous = $index - 1; $previous >= 0; --$previous) {
            $position = array_search($parts[$previous], $order, true);
            if ($position !== false) {
                return $position + 1;
            }
        }
        for ($next = $index + 1; $next < count($parts); ++$next) {
            $position = array_search($parts[$next], $order, true);
            if ($position !== false) {
                return $position;
            }
        }

        return count($order);
    }

    private static function obsoleteSetting(string $key, array $parts): bool
    {
        foreach (['status-', 'select-'] as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return !in_array(substr($key, strlen($prefix)), $parts, true);
            }
        }

        return false;
    }

    private static function query(string $moduleName): object
    {
        return method_exists(DB::class, 'attach')
            ? DB::query()->from('module_setting')->whereEqual('module_name', $moduleName)
            : DB::table('module_setting')->where('module_name', '=', $moduleName);
    }
}
