<?php

namespace DynamicContent\Http\Requests;

use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;
use Throwable;

class CollectionFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        /** @var CollectionField|null $field */
        $field = $this->route('field');

        $this->merge([
            // "multiple" cannot be changed once the field exists.
            'multiple' => $field ? $field->multiple : $this->boolean('multiple'),
            'validation' => array_values(array_filter(
                array_map(fn ($rule) => is_string($rule) ? trim($rule) : $rule, (array) $this->input('validation', [])),
                fn ($rule) => filled($rule),
            )),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $registry = app(FieldTypeRegistry::class);
        /** @var Collection $collection */
        $collection = $this->route('collection');
        /** @var CollectionField|null $field */
        $field = $this->route('field');

        $type = $registry->has((string) $this->input('type')) ? $registry->get($this->input('type')) : null;
        $needsOptions = (bool) $type?->supportsOptions();

        return [
            'name' => ['required', 'string', 'max:255'],
            'handle' => [
                'required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::notIn(CollectionField::RESERVED_HANDLES),
                Rule::unique('collection_fields', 'handle')
                    ->where('collection_id', $collection->getKey())
                    ->ignore($field?->getKey()),
            ],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', 'string', Rule::in(array_keys(array_filter($registry->all(), fn ($t) => match ($field?->multiple) {
                null => true,
                true => $t->supportsMultiple(),
                false => ! $t->alwaysMultiple(),
            })))],
            'settings' => ['nullable', 'array'],
            ...($type?->settingsRules() ?? []),
            'multiple' => ['boolean'],
            'options' => $needsOptions ? ['required', 'array', 'min:1'] : ['nullable', 'array', 'max:0'],
            'options.*.label' => ['required', 'string', 'max:255'],
            'options.*.value' => ['required', 'string', 'max:255', 'distinct'],
            'default' => ['nullable', 'string', 'max:2000'],
            'validation' => ['array'],
            'validation.*' => ['string', 'max:255', 'distinct'],
        ];
    }

    /** @return array<int, \Closure> */
    public function after(): array
    {
        return [
            function (ValidatorInstance $validator) {
                $rules = $this->input('validation', []);

                if ($validator->errors()->isNotEmpty() || $rules === []) {
                    return;
                }

                // Only rules from the catalogue, with parameters where needed.
                foreach ($rules as $index => $rule) {
                    if ($problem = ValidationRules::problem($rule)) {
                        $validator->errors()->add("validation.{$index}", $problem);
                    }
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Make sure the custom rules are real Laravel rules.
                try {
                    Validator::make(['value' => null], ['value' => $rules])->passes();
                } catch (Throwable) {
                    $validator->errors()->add('validation', __('dynamic-content::validation.rules_invalid'));
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'handle.regex' => __('dynamic-content::validation.handle_format'),
            'handle.not_in' => __('dynamic-content::validation.handle_reserved'),
            'validation.*.distinct' => __('dynamic-content::validation.rules_distinct'),
            'options.required' => __('dynamic-content::validation.options_required'),
            'options.max' => __('dynamic-content::validation.options_unused'),
            'options.*.value.distinct' => __('dynamic-content::validation.options_distinct'),
            'type.in' => __('dynamic-content::validation.type_invalid'),
        ];
    }

    /** @return array<string, mixed> */
    public function fieldData(): array
    {
        $data = $this->validated();
        $type = app(FieldTypeRegistry::class)->get($data['type']);

        /** @var CollectionField|null $field */
        $field = $this->route('field');

        $data['multiple'] = $field ? $field->multiple : ($type->alwaysMultiple() || ($type->supportsMultiple() && $data['multiple']));
        $data['options'] = $type->supportsOptions() ? array_values($data['options']) : null;
        $settings = $type->normalizeSettings((array) ($data['settings'] ?? []));
        $data['settings'] = $settings === [] ? null : $settings;
        $data['validation'] = $data['validation'] ?: null;

        return $data;
    }
}
