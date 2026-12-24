<?php

use App\Features\Seo\Controllers\SitemapXmlController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/docs/api');
});

// XML Sitemaps
Route::name('seo.sitemap.xml.')->group(function () {
    Route::get('/sitemap.xml', [SitemapXmlController::class, 'index'])->name('index');
    Route::get('/sitemaps/static.xml', [SitemapXmlController::class, 'staticPages'])->name('static');
    Route::get('/sitemaps/articles-{page}.xml', [SitemapXmlController::class, 'articles'])
        ->whereNumber('page')
        ->name('articles');
    Route::get('/sitemaps/profiles-{page}.xml', [SitemapXmlController::class, 'profiles'])
        ->whereNumber('page')
        ->name('profiles');
});
