<?php

namespace App\Features\Seo\Resources;

use App\Features\Article\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * SitemapArticleResource
 *
 * Published article entry for sitemap generation
 *
 * @mixin Article
 */
class SitemapArticleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'author_username' => $this->user->username,
            'path' => "/{$this->user->username}/{$this->slug}",
            'published_at' => $this->published_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
