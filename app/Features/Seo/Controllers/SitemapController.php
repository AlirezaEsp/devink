<?php

namespace App\Features\Seo\Controllers;

use App\Features\Seo\Resources\SitemapArticleResource;
use App\Features\Seo\Resources\SitemapProfileResource;
use App\Features\Seo\Services\SitemapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SitemapController
{
    public function __construct(
        private readonly SitemapService $sitemapService
    ) {}

    /**
     * Index
     *
     * Get sitemap index summary (counts and last modified dates).
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        return response()->json(
            $this->sitemapService->getSummary()
        );
    }

    /**
     * Articles
     *
     * List published articles for sitemap generation.
     *
     * @param  Request  $request
     * @return AnonymousResourceCollection
     */
    public function articles(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.SitemapService::MAX_PER_PAGE],
        ]);

        $perPage = (int) ($validated['per_page'] ?? SitemapService::DEFAULT_PER_PAGE);

        return SitemapArticleResource::collection(
            $this->sitemapService->getArticles($perPage)
        );
    }

    /**
     * Profiles
     *
     * List public user profiles for sitemap generation.
     *
     * @param  Request  $request
     * @return AnonymousResourceCollection
     */
    public function profiles(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.SitemapService::MAX_PER_PAGE],
        ]);

        $perPage = (int) ($validated['per_page'] ?? SitemapService::DEFAULT_PER_PAGE);

        return SitemapProfileResource::collection(
            $this->sitemapService->getProfiles($perPage)
        );
    }
}
