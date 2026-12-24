<?php

use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

describe('SiteSetting Show', function () {
    describe('Success', function () {
        it('returns a single public site setting by key.', function () {
            SiteSetting::factory()->create([
                'key' => 'site_name',
                'value' => 'Devink',
                'group' => SettingGroup::General,
                'is_public' => true,
            ]);

            $response = getJson(route('settings.show', ['key' => 'site_name']));

            $response
                ->assertOk()
                ->assertExactJsonStructure([
                    'key',
                    'value',
                    'group',
                    'updated_at',
                ])
                ->assertJson([
                    'key' => 'site_name',
                    'value' => 'Devink',
                    'group' => SettingGroup::General->value,
                ]);
        });
    });

    describe('Access Failure', function () {
        it('returns 404 when the setting is private.', function () {
            SiteSetting::factory()->private()->create([
                'key' => 'internal_api_key',
                'value' => 'secret',
            ]);

            $response = getJson(route('settings.show', ['key' => 'internal_api_key']));

            $response->assertNotFound();
        });

        it('returns 404 when the setting does not exist.', function () {
            $response = getJson(route('settings.show', ['key' => 'non_existent_key']));

            $response->assertNotFound();
        });
    });
});
