<?php

namespace App\Features\Article\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $articleId = $this->route('id');

        return [
            'title' => [
                'sometimes',
                'string',
                'max:255',
            ],
            'slug' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('articles', 'slug')->ignore($articleId),
            ],
            'body' => [
                'sometimes',
                'string',
            ],
            'tags' => [
                'sometimes',
                'array',
                'max:5',
            ],
            'tags.*' => [
                'integer',
                'distinct',
                'exists:tags,id',
            ],
            'category_id' => [
                'sometimes',
                'integer',
                'exists:categories,id',
            ],
        ];
    }
}
