<?php

namespace App\Features\Seo\Services;

use App\Features\Account\Models\User;
use App\Features\Article\Models\Article;
use App\Features\Setting\Services\SiteSettingService;
use Illuminate\Support\Carbon;

class SitemapXmlService
{
    public function __construct(
        private readonly SitemapService $sitemapService,
        private readonly SiteSettingService $siteSettingService,
    ) {}

    /**
     * Build the root sitemap index XML.
     */
    public function buildIndexXml(): string
    {
        $baseUrl = $this->baseUrl();
        $summary = $this->sitemapService->getSummary();

        $sitemaps = [
            [
                'loc' => "{$baseUrl}/sitemaps/static.xml",
                'lastmod' => null,
            ],
        ];

        $articlePages = (int) ceil($summary['articles']['count'] / SitemapService::XML_PER_PAGE);
        for ($page = 1; $page <= $articlePages; $page++) {
            $sitemaps[] = [
                'loc' => "{$baseUrl}/sitemaps/articles-{$page}.xml",
                'lastmod' => $summary['articles']['last_modified_at']
                    ? Carbon::parse($summary['articles']['last_modified_at'])->toAtomString()
                    : null,
            ];
        }

        $profilePages = (int) ceil($summary['profiles']['count'] / SitemapService::XML_PER_PAGE);
        for ($page = 1; $page <= $profilePages; $page++) {
            $sitemaps[] = [
                'loc' => "{$baseUrl}/sitemaps/profiles-{$page}.xml",
                'lastmod' => $summary['profiles']['last_modified_at']
                    ? Carbon::parse($summary['profiles']['last_modified_at'])->toAtomString()
                    : null,
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($sitemaps as $sitemap) {
            $lines[] = '  <sitemap>';
            $lines[] = '    <loc>'.$this->escape($sitemap['loc']).'</loc>';
            if ($sitemap['lastmod'] !== null) {
                $lines[] = '    <lastmod>'.$this->escape($sitemap['lastmod']).'</lastmod>';
            }
            $lines[] = '  </sitemap>';
        }

        $lines[] = '</sitemapindex>';

        return implode("\n", $lines)."\n";
    }

    /**
     * Build static pages XML urlset.
     */
    public function buildStaticXml(): string
    {
        $baseUrl = $this->baseUrl();

        return $this->renderUrlSet([
            [
                'loc' => "{$baseUrl}/",
                'lastmod' => null,
            ],
        ]);
    }

    /**
     * Build published articles XML urlset for a given page.
     * Returns null when the requested page has no entries.
     */
    public function buildArticlesXml(int $page): ?string
    {
        if ($page < 1) {
            return null;
        }

        $paginator = $this->sitemapService->getArticlesForXml($page);

        if ($paginator->isEmpty()) {
            return null;
        }

        $baseUrl = $this->baseUrl();

        $urls = $paginator->getCollection()->map(fn (Article $article) => [
            'loc' => "{$baseUrl}/{$article->user->username}/{$article->slug}",
            'lastmod' => $article->updated_at?->toAtomString(),
        ])->all();

        return $this->renderUrlSet($urls);
    }

    /**
     * Build published authors XML urlset for a given page.
     * Returns null when the requested page has no entries.
     */
    public function buildProfilesXml(int $page): ?string
    {
        if ($page < 1) {
            return null;
        }

        $paginator = $this->sitemapService->getProfilesForXml($page);

        if ($paginator->isEmpty()) {
            return null;
        }

        $baseUrl = $this->baseUrl();

        $urls = $paginator->getCollection()->map(fn (User $user) => [
            'loc' => "{$baseUrl}/{$user->username}",
            'lastmod' => $user->updated_at?->toAtomString(),
        ])->all();

        return $this->renderUrlSet($urls);
    }

    /**
     * Render a standard sitemap <urlset> document.
     *
     * @param  array<int, array{loc: string, lastmod: ?string}>  $urls
     */
    private function renderUrlSet(array $urls): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $url) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->escape($url['loc']).'</loc>';
            if ($url['lastmod'] !== null) {
                $lines[] = '    <lastmod>'.$this->escape($url['lastmod']).'</lastmod>';
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    private function baseUrl(): string
    {
        $url = $this->siteSettingService->getValue('site_url') ?: config('app.url');

        return rtrim((string) $url, '/');
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }
}
