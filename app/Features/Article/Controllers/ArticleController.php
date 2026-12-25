<?php

namespace App\Features\Article\Controllers;

use App\Features\Account\Models\User;
use App\Features\Article\Enums\ArticleStatus;
use App\Features\Article\Models\Article;
use App\Features\Article\Requests\StoreArticleRequest;
use App\Features\Article\Requests\UpdateArticleRequest;
use App\Features\Article\Resources\ArticleDetailedResource;
use App\Features\Article\Resources\ArticleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ArticleController
{
    /**
     * Store
     */
    public function store(StoreArticleRequest $request): JsonResponse
    {
        // Get new article data
        $articleData = $request->validated();

        $tagIds = $articleData['tags'] ?? [];
        unset($articleData['tags']);

        // Create new article in db
        $newArticle = $request->user()->articles()->create($articleData);

        $newArticle->tags()->sync($tagIds);
        $newArticle->load('category');

        // Return successful message with new stored article resource
        return response()->json([
            'message' => 'Article created successfully.',
            'article' => new ArticleResource($newArticle),
        ], 201);
    }

    /**
     * ShowMine
     */
    public function showMine(Request $request): AnonymousResourceCollection
    {
        // Get authenticated user articles from db
        $articles = Article::query()
            ->with('category')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(3);

        // Return user articles collection
        return ArticleResource::collection($articles);
    }

    /**
     * Preview
     */
    public function preview(Request $request, int $id): ArticleDetailedResource
    {
        // Get authenticated user id
        $userId = $request->user()->id;

        // Find article from db
        $article = Article::query()
            ->with('category')
            ->withCount('reactions')
            ->withExists([
                'reactions as is_reacted' => fn ($query) => $query->where('user_id', $userId),
            ])
            ->findOrFail($id);

        // Check whether user can view this article
        Gate::authorize('view', $article);

        return new ArticleDetailedResource($article);
    }

    /**
     * Update
     */
    public function update(UpdateArticleRequest $request, int $id): JsonResponse
    {
        // Find article from db
        $article = Article::findOrFail($id);

        // Check whether user can update this article
        Gate::authorize('update', $article);

        // Get article data to be updated
        $updateData = $request->validated();

        if (array_key_exists('tags', $updateData)) {
            $tagIds = $updateData['tags'];
            unset($updateData['tags']);

            $article->tags()->sync($tagIds);
        }

        // Update article
        $article->update($updateData);
        $article->load('category');

        return response()->json([
            'message' => 'Article updated successfully.',
            'article' => new ArticleResource($article),
        ]);
    }

    /**
     * Delete
     */
    public function destroy(int $id): JsonResponse
    {
        // Find article from db
        $article = Article::findOrFail($id);

        // Check whether user can delete this article
        Gate::authorize('delete', $article);

        // Delete article
        $article->delete();

        return response()->json([
            'message' => 'Article deleted successfully.',
        ]);
    }

    /**
     * Publish
     */
    public function publish(int $id): JsonResponse
    {
        // Find article from db
        $article = Article::query()
            ->with('category')
            ->findOrFail($id);

        // Check whether user can publish this article
        Gate::authorize('publish', $article);

        // Prevent publishing an already published article
        if ($article->status === ArticleStatus::Published) {
            return response()->json([
                'message' => 'Article has already been published.',
            ], 409);
        }

        // Update status and published fields
        $article->forceFill([
            'status' => ArticleStatus::Published,
            'published_at' => now(),
        ])->save();

        return response()->json([
            'message' => 'Article published successfully.',
            'article' => new ArticleResource($article),
        ]);
    }

    /**
     * Unpublish
     */
    public function unpublish(int $id): JsonResponse
    {
        // Find article from db
        $article = Article::query()
            ->with('category')
            ->findOrFail($id);

        // Check whether user can unpublish this article
        Gate::authorize('unpublish', $article);

        // Prevent unpublishing an already drafted article
        if ($article->status === ArticleStatus::Draft) {
            return response()->json([
                'message' => 'Article is already a draft.',
            ], 409);
        }

        // Update status and published_at fields
        $article->forceFill([
            'status' => ArticleStatus::Draft,
            'published_at' => null,
        ])->save();

        return response()->json([
            'message' => 'Article unpublished successfully. Now it is a draft.',
            'article' => new ArticleResource($article),
        ]);
    }

    /**
     * Show
     */
    public function show(string $username, string $slug): ArticleDetailedResource
    {
        // Find author
        $author = User::query()
            ->where('username', $username)
            ->firstOrFail();

        // Get authenticated user id (nullable)
        $userId = auth()->id();

        // Fetch article from db
        $article = Article::query()
            ->with('category')
            ->withCount('reactions')
            ->withExists([
                'reactions as is_reacted' => fn ($query) => $query->where('user_id', $userId),
            ])
            ->where('user_id', $author->id)
            ->where('slug', $slug)
            ->where('status', ArticleStatus::Published)
            ->firstOrFail();

        return new ArticleDetailedResource($article);
    }
}
