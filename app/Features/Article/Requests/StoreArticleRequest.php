<?php

namespace App\Features\Article\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'slug' => [
                'required',
                'string',
                'max:100',
                'unique:articles,slug',
            ],
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],
            'body' => [
                'required',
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
        ];
    }
}
