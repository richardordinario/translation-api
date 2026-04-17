<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $translationId = $this->route('translation')?->getKey();

        return [
            'key' => ['sometimes', 'string', 'max:255', 'regex:/^[a-z0-9._-]+$/i', Rule::unique('translations', 'key')->ignore($translationId)],
            'translations' => ['sometimes', 'array', 'min:1'],
            'translations.*' => ['required_with:translations', 'string'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
