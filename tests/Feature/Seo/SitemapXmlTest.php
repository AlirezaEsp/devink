<?php

use App\Features\Account\Models\User;
use App\Features\Article\Models\Article;
use App\Features\Setting\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function () {
    SiteSetting::factory()->create([
        'key' => 'site_url',
        'value' => 'https://devink.dev',
    ]);
});

describe('XML Sitemap', function () {
    it('serves a valid sitemap index XML using configured site_url.', function () {
        $author = User::factory()->create(['username' => 'devauthor']);
        Article::factory()->for($author)->published()->create(['slug' => 'hello-world']);

        $response = get(route('seo.sitemap.xml.index'));

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee('<loc>https://devink.dev/sitemaps/static.xml</loc>', false)
            ->assertSee('<loc>https://devink.dev/sitemaps/articles-1.xml</loc>', false)
            ->assertSee('<loc>https://devink.dev/sitemaps/profiles-1.xml</loc>', false);

        expect(simplexml_load_string($response->getContent()))->not->toBeFalse();
    });

    it('serves static pages XML.', function () {
        $response = get(route('seo.sitemap.xml.static'));

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://devink.dev/</loc>', false);

        expect(simplexml_load_string($response->getContent()))->not->toBeFalse();
    });

    it('serves only published articles in articles XML.', function () {
        $author = User::factory()->create(['username' => 'devauthor']);
        Article::factory()->for($author)->published()->create(['slug' => 'published-post']);
        Article::factory()->for($author)->create(['slug' => 'draft-post']);

        $response = get(route('seo.sitemap.xml.articles', ['page' => 1]));

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://devink.dev/devauthor/published-post</loc>', false)
            ->assertDontSee('draft-post', false);

        expect(simplexml_load_string($response->getContent()))->not->toBeFalse();
    });

    it('serves only authors with published articles in profiles XML.', function () {
        $author = User::factory()->create(['username' => 'published_author']);
        $reader = User::factory()->create(['username' => 'reader_only']);

        Article::factory()->for($author)->published()->create();

        $response = get(route('seo.sitemap.xml.profiles', ['page' => 1]));

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://devink.dev/published_author</loc>', false)
            ->assertDontSee('reader_only', false);

        expect(simplexml_load_string($response->getContent()))->not->toBeFalse();
    });

    it('returns 404 for empty or out-of-range sitemap pages.', function () {
        get(route('seo.sitemap.xml.articles', ['page' => 1]))->assertNotFound();
        get(route('seo.sitemap.xml.profiles', ['page' => 1]))->assertNotFound();
    });
});
