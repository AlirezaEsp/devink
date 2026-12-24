<?php

namespace App\Features\Setting\Resources;

use App\Features\Setting\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * SiteSettingResource
 *
 * SiteSetting model serialization
 *
 * @mixin SiteSetting
 */
class SiteSettingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'value' => $this->value,
            'group' => $this->group->value,
            'updated_at' => $this->updated_at,
        ];
    }
}
