<?php

namespace App\Features\Seo\Resources;

use App\Features\Account\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * SitemapProfileResource
 *
 * Public user profile entry for sitemap generation
 *
 * @mixin User
 */
class SitemapProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'username' => $this->username,
            'path' => "/{$this->username}",
            'updated_at' => $this->updated_at,
        ];
    }
}
