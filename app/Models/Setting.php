<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Small key/value store for switches the admin flips while the site is live.
 */
class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = ['key', 'value'];

    public static function flag(string $key, bool $default = true): bool
    {
        $value = Cache::remember('setting:'.$key, 60, fn () => static::query()->where('key', $key)->value('value'));

        if ($value === null) {
            return $default;
        }

        return (string) $value === '1';
    }

    public static function setFlag(string $key, bool $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value ? '1' : '0']);
        Cache::forget('setting:'.$key);
    }
}
