<?php

namespace App\Features\Category\Models;

use App\Features\Article\Models\Article;
use Database\Factories\Features\Category\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug'])]
class Category extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return CategoryFactory::new();
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
