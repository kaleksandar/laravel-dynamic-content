<?php

namespace DynamicContent\FieldTypes;

use Closure;
use DynamicContent\Models\CollectionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Validation\Rule;

/**
 * Base class for every field type.
 *
 * To add a new type: extend this class, register it in config/dynamic-content.php
 * ("field_types") and add an input component keyed by the same key() in
 * resources/js/components/dynamic-content/fields/index.ts.
 */
abstract class FieldType
{
    /** Unique key stored in collection_fields.type, e.g. "string". */
    abstract public function key(): string;

    /** Human readable label for the dashboard. */
    abstract public function label(): string;

    /**
     * Add the column used for single (non-multiple) values to the entries table.
     */
    abstract public function column(Blueprint $table, string $name): ColumnDefinition;

    /**
     * Settings specific to this field type, stored in collection_fields.settings
     * and edited in the field dialog. Keyed by setting name:
     *
     *  - label:    shown in the dashboard
     *  - type:     "select", "multiselect", "text", "number" or "boolean" (default "text")
     *  - options:  value => label, for "select" and "multiselect" (a closure when they need a query)
     *  - default:  used when the setting is not given
     *  - required: whether a value must be given (default false)
     *  - help:     optional help text
     *  - rules:    extra validation rules for the value
     *
     * @return array<string, array{label: string, type?: string, options?: array<array-key, string>|Closure(): array<array-key, string>, default?: mixed, required?: bool, help?: string, rules?: array<int, mixed>}>
     */
    public function settings(): array
    {
        return [];
    }

    /**
     * Validation rules for the settings of this type ("settings.<name>" keys).
     *
     * @return array<string, array<int, mixed>>
     */
    public function settingsRules(): array
    {
        $rules = [];

        foreach ($this->settings() as $key => $setting) {
            $type = $setting['type'] ?? 'text';
            $allowed = in_array($type, ['select', 'multiselect'], true)
                ? Rule::in(array_map('strval', array_keys($this->settingOptions($setting))))
                : null;

            if ($type === 'multiselect') {
                $rules["settings.{$key}.*"] = [$allowed];
            }

            $base = match ($type) {
                'select' => ['string', $allowed],
                'multiselect' => ['array'],
                'boolean' => ['boolean'],
                'number' => ['numeric'],
                default => ['string', 'max:2000'],
            };

            $rules["settings.{$key}"] = [
                ($setting['required'] ?? false) ? 'required' : 'nullable',
                ...$base,
                ...($setting['rules'] ?? []),
            ];
        }

        return $rules;
    }

    /**
     * Keep only the settings this type declares, filling in defaults and
     * casting values to their setting type.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function normalizeSettings(array $values): array
    {
        $settings = [];

        foreach ($this->settings() as $key => $setting) {
            $value = $values[$key] ?? null;

            if ($value === null || $value === '') {
                $value = $setting['default'] ?? null;
            }

            $settings[$key] = $value === null ? null : match ($setting['type'] ?? 'text') {
                'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                'number' => $value + 0,
                'multiselect' => array_values(array_unique(array_map('strval', (array) $value))),
                default => (string) $value,
            };
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $setting
     * @return array<array-key, string>
     */
    protected function settingOptions(array $setting): array
    {
        return value($setting['options'] ?? []);
    }

    /** The default value of a setting, if any. */
    public function settingDefault(string $key): mixed
    {
        return $this->settings()[$key]['default'] ?? null;
    }

    /** Whether the field needs a list of options (label / value). */
    public function supportsOptions(): bool
    {
        return false;
    }

    /** Whether the field can store multiple values. */
    public function supportsMultiple(): bool
    {
        return true;
    }

    /** Whether the field always stores multiple values (e.g. checkboxes). */
    public function alwaysMultiple(): bool
    {
        return false;
    }

    /**
     * Rules applied to one value (for multiple fields: to each item).
     *
     * @return array<int, mixed>
     */
    public function valueRules(CollectionField $field): array
    {
        return ['string'];
    }

    /**
     * SQL expression used to sort by this field. $column is already wrapped
     * (e.g. "entries_1"."title"). Default: case-insensitive text order.
     */
    public function sortExpression(string $column, CollectionField $field): string
    {
        return "lower({$column})";
    }

    /** Whether a search term is matched against the stored value itself. */
    public function searchesStoredValue(): bool
    {
        return true;
    }

    /**
     * Stored values that should match a search term besides a plain "contains"
     * match on the value itself. Default: values of options whose label matches.
     *
     * @return list<string>
     */
    public function matchingValues(string $search, CollectionField $field): array
    {
        return collect($field->options ?? [])
            ->filter(fn (array $option) => str_contains(mb_strtolower($option['label']), mb_strtolower($search)))
            ->pluck('value')
            ->map(fn ($value) => (string) $value)
            ->values()
            ->all();
    }

    /** Convert an incoming value to what is stored in the database. */
    public function toStorage(mixed $value, CollectionField $field): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_scalar($value) ? (string) $value : json_encode($value);
    }

    /** Convert a stored value to what is returned to the dashboard / app. */
    public function fromStorage(mixed $value, CollectionField $field): mixed
    {
        return $value;
    }

    /**
     * Metadata sent to the dashboard.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'settings' => collect($this->settings())
                ->map(fn (array $setting, string $key) => [
                    'key' => $key,
                    'label' => $setting['label'],
                    'type' => $setting['type'] ?? 'text',
                    'options' => collect($this->settingOptions($setting))
                        ->map(fn (string $label, string|int $value) => ['value' => (string) $value, 'label' => $label])
                        ->values()
                        ->all(),
                    'default' => $setting['default'] ?? null,
                    'required' => $setting['required'] ?? false,
                    'help' => $setting['help'] ?? null,
                ])
                ->values()
                ->all(),
            'supports_options' => $this->supportsOptions(),
            'supports_multiple' => $this->supportsMultiple(),
            'always_multiple' => $this->alwaysMultiple(),
        ];
    }
}
