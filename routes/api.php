<?php

use App\Features\Account\Controllers\AuthController;
use App\Features\Account\Controllers\ProfileController;
use App\Features\Account\Controllers\UserController;
use App\Features\Article\Controllers\ArticleController;
use App\Features\Category\Controllers\CategoryController;
use App\Features\Reaction\Controllers\ReactionController;
use App\Features\Tag\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Account routes
    Route::prefix('accounts')->name('accounts.')->group(function () {

        // Authentication routes
        Route::prefix('auth')->name('auth.')->group(function () {

            // Without auth
            Route::post('register', [AuthController::class, 'register'])
                ->name('register');

            Route::get('verify/{id}/{hash}', [AuthController::class, 'verify'])
                ->middleware('signed')
                ->name('verification.verify');

            Route::post('login', [AuthController::class, 'login'])
                ->name('login');

            Route::post('forgot-password', [AuthController::class, 'forgotPassword'])
                ->name('forgot-password');

            Route::post('reset-password', [AuthController::class, 'resetPassword'])
                ->name('reset-password');

            // With auth
            Route::middleware('auth:sanctum')->group(function () {

                Route::post('resend', [AuthController::class, 'resend'])
                    ->middleware('throttle:6,1')
                    ->name('verification.resend');

                Route::post('logout', [AuthController::class, 'logout'])
                    ->name('logout');

                Route::get('show', [AuthController::class, 'show'])
                    ->name('show');

                Route::patch('update', [AuthController::class, 'update'])
                    ->name('update');
            });
        });

        // User management routes
        Route::middleware([
            'auth:sanctum',
            'permission:manage users',
        ])->prefix('users')->name('users.')->group(function () {

            Route::patch('{user}/role', [UserController::class, 'updateRole'])
                ->name('update.role');
        });

        // Profile routes
        Route::prefix('profile')->name('profile.')->group(function () {

            // Public profile
            Route::get('public/{username}', [ProfileController::class, 'showPublic'])
                ->name('show.public');

            // Private profile
            Route::middleware('auth:sanctum')->group(function () {

                Route::get('private', [ProfileController::class, 'show'])
                    ->name('show');

                Route::patch('private', [ProfileController::class, 'update'])
                    ->name('update');
            });
        });
    });

    // Article routes
    Route::prefix('articles')->name('articles.')->group(function () {

        // Public article
        Route::get('{username}/{slug}', [ArticleController::class, 'show'])
            ->name('show');

        // Authenticated article routes
        Route::middleware('auth:sanctum')->group(function () {

            // Create article
            Route::post('', [ArticleController::class, 'store'])
                ->middleware('permission:create articles')
                ->name('store');

            // Show authenticated user's articles
            Route::get('mine', [ArticleController::class, 'showMine'])
                ->name('show.mine');

            // Preview article
            Route::get('{id}/preview', [ArticleController::class, 'preview'])
                ->middleware('permission:view own articles')
                ->name('preview');

            // Update article
            Route::patch('{id}', [ArticleController::class, 'update'])
                ->middleware('permission:edit own articles')
                ->name('update');

            // Delete article
            Route::delete('{id}', [ArticleController::class, 'destroy'])
                ->middleware('permission:delete own articles')
                ->name('destroy');

            // Publish article
            Route::post('{id}/publish', [ArticleController::class, 'publish'])
                ->middleware('permission:publish own articles')
                ->name('publish');

            // Unpublish article
            Route::post('{id}/unpublish', [ArticleController::class, 'unpublish'])
                ->middleware('permission:unpublish own articles')
                ->name('unpublish');
        });
    });

    // Reaction routes
    Route::prefix('articles')->name('articles.')->group(function () {

        Route::middleware('auth:sanctum')->group(function () {

            Route::post('{id}/reaction', [ReactionController::class, 'store'])
                ->name('like');

            Route::delete('{id}/reaction', [ReactionController::class, 'destroy'])
                ->name('unlike');
        });
    });

    // Category routes
    Route::prefix('categories')->name('categories.')->group(function () {

        Route::get('', [CategoryController::class, 'showCategories'])
            ->name('show.categories');
    });

    // Tag routes
    Route::prefix('tags')->name('tags.')->group(function () {

        Route::get('', [TagController::class, 'showTags'])
            ->name('show.tags');
    });
});
