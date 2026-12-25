<?php

namespace App\Features\Article\Policies;

use App\Features\Account\Models\User;
use App\Features\Article\Models\Article;

class ArticlePolicy
{
    public function before(User $user): ?bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function view(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }

    public function update(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }

    public function publish(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }

    public function unpublish(User $user, Article $article): bool
    {
        return $user->id === $article->user_id;
    }
}
