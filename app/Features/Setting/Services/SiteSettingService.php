<?php

namespace App\Features\Setting\Services;

use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Models\SiteSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SiteSettingService
{
    public const CACHE_KEY = 'site_settings:all';

    public const CACHE_TTL_SECONDS = 3600;

    /**
     * Get all cached settings.
     *
     * @return Collection<int, SiteSetting>
     */
    public function all(): Collection
    {
        return Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            fn () => SiteSetting::query()->orderBy('group')->orderBy('key')->get()
        );
    }

    /**
     * Get public settings, optionally filtered by group.
     *
     * @return Collection<int, SiteSetting>
     */
    public function getPublic(?SettingGroup $group = null): Collection
    {
        $settings = $this->all()->filter(fn (SiteSetting $setting) => $setting->is_public);

        if ($group !== null) {
            $settings = $settings->filter(fn (SiteSetting $setting) => $setting->group === $group);
        }

        return $settings->values();
    }

    /**
     * Get a single public setting by key.
     */
    public function getPublicByKey(string $key): ?SiteSetting
    {
        return $this->all()->first(
            fn (SiteSetting $setting) => $setting->is_public && $setting->key === $key
        );
    }

    /**
     * Get a setting's raw value by key.
     */
    public function getValue(string $key, ?string $default = null): ?string
    {
        $setting = $this->all()->first(fn (SiteSetting $setting) => $setting->key === $key);

        return $setting?->value ?? $default;
    }

    /**
     * Create or update multiple site settings atomically.
     *
     * @param  array<int, array{key: string, value: ?string, group?: string, is_public?: bool}>  $items
     * @return Collection<int, SiteSetting>
     */
    public function upsertMany(array $items): Collection
    {
        $updated = DB::transaction(function () use ($items) {
            $results = new Collection();

            foreach ($items as $item) {
                $attributes = [
                    'value' => $item['value'] ?? null,
                ];

                if (array_key_exists('group', $item)) {
                    $attributes['group'] = $item['group'];
                }

                if (array_key_exists('is_public', $item)) {
                    $attributes['is_public'] = $item['is_public'];
                }

                $results->push(
                    SiteSetting::query()->updateOrCreate(
                        ['key' => $item['key']],
                        $attributes
                    )
                );
            }

            return $results;
        });

        $this->clearCache();

        return $updated;
    }

    /**
     * Clear cached site settings.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
