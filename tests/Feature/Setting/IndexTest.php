<?php

use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

describe('SiteSetting Index', function () {
    describe('Success', function () {
        it('returns only public site settings.', function () {
            SiteSetting::factory()->create([
                'key' => 'site_name',
                'value' => 'Devink',
                'group' => SettingGroup::General,
                'is_public' => true,
            ]);

            SiteSetting::factory()->group(SettingGroup::Seo)->create([
                'key' => 'default_meta_title',
                'value' => 'Devink SEO',
                'is_public' => true,
            ]);

            SiteSetting::factory()->private()->create([
                'key' => 'internal_secret',
                'value' => 'hidden',
                'group' => SettingGroup::System,
            ]);

            $response = getJson(route('settings.index'));

            $response
                ->assertOk()
                ->assertJsonCount(2)
                ->assertJsonFragment(['key' => 'site_name', 'value' => 'Devink', 'group' => 'general'])
                ->assertJsonFragment(['key' => 'default_meta_title', 'value' => 'Devink SEO', 'group' => 'seo'])
                ->assertJsonMissing(['key' => 'internal_secret']);
        });

        it('filters public site settings by group.', function () {
            SiteSetting::factory()->group(SettingGroup::General)->create([
                'key' => 'site_name',
                'value' => 'Devink',
            ]);

            SiteSetting::factory()->group(SettingGroup::Seo)->create([
                'key' => 'default_meta_title',
                'value' => 'Devink SEO',
            ]);

            $response = getJson(route('settings.index', ['group' => SettingGroup::Seo->value]));

            $response
                ->assertOk()
                ->assertJsonCount(1)
                ->assertJsonFragment(['key' => 'default_meta_title', 'group' => 'seo'])
                ->assertJsonMissing(['key' => 'site_name']);
        });
    });

    describe('Validation Failure', function () {
        it('rejects an invalid group filter.', function () {
            $response = getJson(route('settings.index', ['group' => 'invalid-group']));

            $response
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['group']);
        });
    });
});
