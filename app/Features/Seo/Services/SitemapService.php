<?php

namespace App\Features\Seo\Services;

use App\Features\Account\Models\User;
use App\Features\Article\Enums\ArticleStatus;
use App\Features\Article\Models\Article;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapService
{
    public const SUMMARY_CACHE_KEY = 'seo:sitemap:summary';

    public const SUMMARY_CACHE_TTL_SECONDS = 600;

    public const DEFAULT_PER_PAGE = 100;

    public const MAX_PER_PAGE = 1000;

    public const XML_PER_PAGE = 5000;

    /**
     * Get cached sitemap index summary (counts and latest modification dates).
     *
     * @return array{
     *     articles: array{count: int, last_modified_at: ?string},
     *     profiles: array{count: int, last_modified_at: ?string}
     * }
     */
    public function getSummary(): array
    {
        return Cache::remember(
            self::SUMMARY_CACHE_KEY,
            self::SUMMARY_CACHE_TTL_SECONDS,
            function () {
                $articleQuery = Article::query()
                    ->where('status', ArticleStatus::Published)
                    ->whereHas('user');

                $articlesCount = (clone $articleQuery)->count();
                $articlesLastModified = (clone $articleQuery)->max('updated_at');

                $profileQuery = $this->publishedAuthorsQuery();
                $profilesCount = (clone $profileQuery)->count();
                $profilesLastModified = (clone $profileQuery)->max('updated_at');

                return [
                    'articles' => [
                        'count' => $articlesCount,
                        'last_modified_at' => $articlesLastModified
                            ? Carbon::parse($articlesLastModified)->toISOString()
                            : null,
                    ],
                    'profiles' => [
                        'count' => $profilesCount,
                        'last_modified_at' => $profilesLastModified
                            ? Carbon::parse($profilesLastModified)->toISOString()
                            : null,
                    ],
                ];
            }
        );
    }

    /**
     * Get paginated published articles for sitemap generation.
     *
     * @return LengthAwarePaginator<int, Article>
     */
    public function getArticles(int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), self::MAX_PER_PAGE);

        return Article::query()
            ->select(['id', 'user_id', 'slug', 'published_at', 'updated_at'])
            ->with('user:id,username')
            ->where('status', ArticleStatus::Published)
            ->whereHas('user')
            ->latest('updated_at')
            ->paginate($perPage);
    }

    /**
     * Get paginated public user profiles for sitemap generation.
     *
     * Only includes active authors who have at least one published article.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function getProfiles(int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), self::MAX_PER_PAGE);

        return $this->publishedAuthorsQuery()
            ->select(['id', 'username', 'updated_at'])
            ->latest('updated_at')
            ->paginate($perPage);
    }

    /**
     * Get a chunk of published articles for XML sitemap generation.
     *
     * @return LengthAwarePaginator<int, Article>
     */
    public function getArticlesForXml(int $page = 1, int $perPage = self::XML_PER_PAGE): LengthAwarePaginator
    {
        return Article::query()
            ->select(['id', 'user_id', 'slug', 'published_at', 'updated_at'])
            ->with('user:id,username')
            ->where('status', ArticleStatus::Published)
            ->whereHas('user')
            ->latest('updated_at')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get a chunk of published authors for XML sitemap generation.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function getProfilesForXml(int $page = 1, int $perPage = self::XML_PER_PAGE): LengthAwarePaginator
    {
        return $this->publishedAuthorsQuery()
            ->select(['id', 'username', 'updated_at'])
            ->latest('updated_at')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Base query for active authors with at least one published article.
     *
     * @return Builder<User>
     */
    private function publishedAuthorsQuery(): Builder
    {
        return User::query()->whereHas(
            'articles',
            fn (Builder $query) => $query->where('status', ArticleStatus::Published)
        );
    }

    /**
     * Clear cached sitemap summary.
     */
    public function clearCache(): void
    {
        Cache::forget(self::SUMMARY_CACHE_KEY);
    }
}
