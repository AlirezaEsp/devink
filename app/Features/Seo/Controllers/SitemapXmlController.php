<?php

namespace App\Features\Seo\Controllers;

use App\Features\Seo\Services\SitemapXmlService;
use Illuminate\Http\Response;

class SitemapXmlController
{
    public function __construct(
        private readonly SitemapXmlService $sitemapXmlService
    ) {}

    /**
     * Serve the root sitemap index XML (/sitemap.xml).
     */
    public function index(): Response
    {
        return $this->xmlResponse(
            $this->sitemapXmlService->buildIndexXml()
        );
    }

    /**
     * Serve static pages XML (/sitemaps/static.xml).
     */
    public function staticPages(): Response
    {
        return $this->xmlResponse(
            $this->sitemapXmlService->buildStaticXml()
        );
    }

    /**
     * Serve published articles XML (/sitemaps/articles-{page}.xml).
     */
    public function articles(int $page): Response
    {
        $xml = $this->sitemapXmlService->buildArticlesXml($page);

        abort_if($xml === null, 404);

        return $this->xmlResponse($xml);
    }

    /**
     * Serve published authors XML (/sitemaps/profiles-{page}.xml).
     */
    public function profiles(int $page): Response
    {
        $xml = $this->sitemapXmlService->buildProfilesXml($page);

        abort_if($xml === null, 404);

        return $this->xmlResponse($xml);
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=600',
        ]);
    }
}
