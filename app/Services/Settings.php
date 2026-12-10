<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\SiteSwitches;
use Illuminate\Support\Facades\Cache;

/**
 * The one place a view asks whether something is shown.
 *
 * All switches are read as one cached array, so a page does not query per
 * switch, and saving any switch clears the cache so the next page load is the
 * new state without a deploy.
 */
class Settings
{
    private const CACHE_KEY = 'site-switches';

    public function on(string $key): bool
    {
        $values = $this->values();

        return $values[$key] ?? SiteSwitches::default($key);
    }

    /** @return array<string, bool> */
    public function values(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $stored = Setting::query()->pluck('value', 'key')->all();
            $values = [];

            foreach (SiteSwitches::all() as $key => $definition) {
                $values[$key] = array_key_exists($key, $stored)
                    ? (string) $stored[$key] === '1'
                    : $definition['default'];
            }

            return $values;
        });
    }

    public function set(string $key, bool $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value ? '1' : '0']);
        Cache::forget(self::CACHE_KEY);
        Cache::forget('setting:'.$key);
    }
}
