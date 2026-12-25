<?php

namespace DynamicContent\Http\Requests;

use DynamicContent\Models\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Collection|null $collection */
        $collection = $this->route('collection');

        return [
            'name' => ['required', 'string', 'max:255'],
            'handle' => [
                'required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('collections', 'handle')->ignore($collection?->getKey()),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'handle.regex' => __('dynamic-content::validation.handle_format'),
        ];
    }
}
