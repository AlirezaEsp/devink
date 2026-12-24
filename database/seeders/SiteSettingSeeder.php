<?php

namespace Database\Seeders;

use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Models\SiteSetting;
use App\Features\Setting\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    /**
     * Seed default site settings.
     */
    public function run(): void
    {
        $defaults = [
            // General
            ['key' => 'site_name', 'value' => 'Devink', 'group' => SettingGroup::General, 'is_public' => true],
            ['key' => 'site_tagline', 'value' => 'A developer-focused publishing platform', 'group' => SettingGroup::General, 'is_public' => true],
            ['key' => 'site_url', 'value' => config('app.url'), 'group' => SettingGroup::General, 'is_public' => true],
            ['key' => 'logo_url', 'value' => '/images/logo/devink-logo.png', 'group' => SettingGroup::General, 'is_public' => true],
            ['key' => 'contact_email', 'value' => 'hello@devink.dev', 'group' => SettingGroup::General, 'is_public' => true],

            // SEO
            ['key' => 'default_meta_title', 'value' => 'Devink — Technical Publishing for Developers', 'group' => SettingGroup::Seo, 'is_public' => true],
            ['key' => 'default_meta_description', 'value' => 'Share, discover, and discuss technical articles written by developers.', 'group' => SettingGroup::Seo, 'is_public' => true],
            ['key' => 'default_og_image', 'value' => '/images/logo/devink-logo.png', 'group' => SettingGroup::Seo, 'is_public' => true],
            ['key' => 'robots_index', 'value' => 'true', 'group' => SettingGroup::Seo, 'is_public' => true],

            // Social
            ['key' => 'social_github', 'value' => null, 'group' => SettingGroup::Social, 'is_public' => true],
            ['key' => 'social_x', 'value' => null, 'group' => SettingGroup::Social, 'is_public' => true],
            ['key' => 'social_linkedin', 'value' => null, 'group' => SettingGroup::Social, 'is_public' => true],

            // System
            ['key' => 'maintenance_mode', 'value' => 'false', 'group' => SettingGroup::System, 'is_public' => true],
            ['key' => 'registration_enabled', 'value' => 'true', 'group' => SettingGroup::System, 'is_public' => true],
        ];

        foreach ($defaults as $setting) {
            SiteSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'group' => $setting['group'],
                    'is_public' => $setting['is_public'],
                ]
            );
        }

        app(SiteSettingService::class)->clearCache();
    }
}
