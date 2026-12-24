<?php

namespace Database\Factories\Features\Setting\Models;

use App\Features\Setting\Enums\SettingGroup;
use App\Features\Setting\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    protected $model = SiteSetting::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2, '_'),
            'value' => fake()->sentence(3),
            'group' => SettingGroup::General,
            'is_public' => true,
        ];
    }

    public function group(SettingGroup $group): static
    {
        return $this->state(fn () => [
            'group' => $group,
        ]);
    }

    public function private(): static
    {
        return $this->state(fn () => [
            'is_public' => false,
        ]);
    }
}
