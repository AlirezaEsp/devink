<?php

use App\Features\Account\Models\User;
use App\Features\Article\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

describe('Seo Sitemap', function () {
    describe('Index', function () {
        it('returns sitemap summary counts for published articles and authors with published articles.', function () {
            $author = User::factory()->create();
            $readerOnly = User::factory()->create();
            $draftAuthor = User::factory()->create();
            $deletedAuthor = User::factory()->create();

            Article::factory()->count(2)->for($author)->published()->create();
            Article::factory()->count(1)->for($draftAuthor)->create(); // draft only
            Article::factory()->count(1)->for($deletedAuthor)->published()->create();

            $deletedAuthor->delete();

            $response = getJson(route('seo.sitemap.index'));

            $response
                ->assertOk()
                ->assertExactJsonStructure([
                    'articles' => ['count', 'last_modified_at'],
                    'profiles' => ['count', 'last_modified_at'],
                ])
                ->assertJson([
                    'articles' => ['count' => 2],
                    'profiles' => ['count' => 1],
                ]);
        });
    });

    describe('Articles', function () {
        it('lists only published non-deleted articles with active authors.', function () {
            $author = User::factory()->create(['username' => 'devauthor']);

            $published = Article::factory()->for($author)->published()->create(['slug' => 'laravel-seo-guide']);
            Article::factory()->for($author)->create(['slug' => 'draft-article']);

            $deletedArticle = Article::factory()->for($author)->published()->create(['slug' => 'deleted-article']);
            $deletedArticle->delete();

            $response = getJson(route('seo.sitemap.articles'));

            $response
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.slug', $published->slug)
                ->assertJsonPath('data.0.author_username', 'devauthor')
                ->assertJsonPath('data.0.path', '/devauthor/laravel-seo-guide')
                ->assertJsonStructure([
                    'data' => [
                        '*' => ['slug', 'author_username', 'path', 'published_at', 'updated_at'],
                    ],
                    'links',
                    'meta',
                ]);
        });

        it('validates per_page query parameter.', function () {
            $response = getJson(route('seo.sitemap.articles', ['per_page' => 5000]));

            $response
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['per_page']);
        });
    });

    describe('Profiles', function () {
        it('lists only active authors with at least one published article.', function () {
            $publishedAuthor = User::factory()->create(['username' => 'active_author']);
            $readerOnly = User::factory()->create(['username' => 'reader_only']);
            $draftAuthor = User::factory()->create(['username' => 'draft_author']);
            $deletedAuthor = User::factory()->create(['username' => 'deleted_author']);

            Article::factory()->for($publishedAuthor)->published()->create();
            Article::factory()->for($draftAuthor)->create();
            Article::factory()->for($deletedAuthor)->published()->create();
            $deletedAuthor->delete();

            $response = getJson(route('seo.sitemap.profiles'));

            $response
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.username', $publishedAuthor->username)
                ->assertJsonPath('data.0.path', '/active_author')
                ->assertJsonStructure([
                    'data' => [
                        '*' => ['username', 'path', 'updated_at'],
                    ],
                    'links',
                    'meta',
                ]);
        });
    });
});
