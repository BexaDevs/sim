<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Admin-editable settings, stored as JSON per key and cached (same as tasharok.org).
 * Secret values are stored encrypted and never sent to the browser.
 *
 *   Settings::get('offline_minutes', 30)   static access through the container singleton
 */
final class Settings
{
    private const CACHE_KEY = 'settings.all';

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        $values = app(self::class)->all();

        return array_key_exists($key, $values) && $values[$key] !== null ? $values[$key] : $default;
    }

    public static function set(string $key, mixed $value, bool $secret = false): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $secret && $value !== null && $value !== '' ? Crypt::encryptString((string) $value) : $value, 'is_secret' => $secret],
        );
        app(self::class)->flush();
    }

    /** @param array<string, mixed> $values */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::set($key, $value);
        }
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        return $this->values = Cache::rememberForever(self::CACHE_KEY, function () {
            $out = [];
            foreach (Setting::query()->get() as $row) {
                $out[$row->key] = $row->is_secret ? $this->decrypt($row->value) : $row->value;
            }

            return $out;
        });
    }

    public function flush(): void
    {
        $this->values = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function decrypt(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null;
        }
    }
}
