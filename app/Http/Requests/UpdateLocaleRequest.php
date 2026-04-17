<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocaleRequest extends FormRequest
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
        $localeId = $this->route('locale')?->getKey();

        return [
            'code' => ['sometimes', 'string', 'max:10', 'regex:/^[a-z]{2,5}([-_][A-Z]{2})?$/', Rule::unique('locales', 'code')->ignore($localeId)],
            'name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
