<?php

namespace App\Features\Setting\Requests;

use App\Features\Setting\Enums\SettingGroup;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'settings' => [
                'required',
                'array',
                'min:1',
            ],
            'settings.*.key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+$/',
                'distinct',
            ],
            'settings.*.value' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'settings.*.group' => [
                'sometimes',
                Rule::enum(SettingGroup::class),
            ],
            'settings.*.is_public' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
