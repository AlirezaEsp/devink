<?php

use App\Features\Account\Models\User;
use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

describe('SiteSetting Update', function () {
    describe('Success', function () {
        it('creates and updates site settings and invalidates cache.', function () {
            SiteSetting::factory()->create([
                'key' => 'site_name',
                'value' => 'Old Name',
                'group' => SettingGroup::General,
            ]);

            // Warm cache before updating
            getJson(route('settings.index'))->assertOk();

            Sanctum::actingAs($this->user);

            $response = patchJson(route('settings.update'), [
                'settings' => [
                    [
                        'key' => 'site_name',
                        'value' => 'Devink',
                        'group' => SettingGroup::General->value,
                    ],
                    [
                        'key' => 'default_meta_title',
                        'value' => 'Devink Platform',
                        'group' => SettingGroup::Seo->value,
                        'is_public' => true,
                    ],
                ],
            ]);

            $response
                ->assertOk()
                ->assertJson([
                    'message' => 'Site settings updated successfully.',
                ])
                ->assertJsonCount(2, 'settings');

            assertDatabaseHas('site_settings', [
                'key' => 'site_name',
                'value' => 'Devink',
                'group' => 'general',
            ]);

            assertDatabaseHas('site_settings', [
                'key' => 'default_meta_title',
                'value' => 'Devink Platform',
                'group' => 'seo',
            ]);

            // Verify cache was invalidated
            getJson(route('settings.show', ['key' => 'site_name']))
                ->assertOk()
                ->assertJson(['value' => 'Devink']);
        });
    });

    describe('Validation Failure', function () {
        it('rejects invalid keys and groups.', function () {
            Sanctum::actingAs($this->user);

            $response = patchJson(route('settings.update'), [
                'settings' => [
                    [
                        'key' => 'Invalid Key!',
                        'value' => 'Test',
                        'group' => 'unknown',
                    ],
                ],
            ]);

            $response
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['settings.0.key', 'settings.0.group']);
        });

        it('rejects empty settings payload.', function () {
            Sanctum::actingAs($this->user);

            $response = patchJson(route('settings.update'), [
                'settings' => [],
            ]);

            $response
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['settings']);
        });
    });

    describe('Access Failure', function () {
        it('rejects unauthenticated requests.', function () {
            $response = patchJson(route('settings.update'), [
                'settings' => [
                    ['key' => 'site_name', 'value' => 'Hacked'],
                ],
            ]);

            $response->assertUnauthorized();
        });
    });
});
