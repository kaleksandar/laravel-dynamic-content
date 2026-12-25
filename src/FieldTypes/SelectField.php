<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Validation\Rule;

class SelectField extends FieldType
{
    public function key(): string
    {
        return 'select';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.select');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->string($name)->nullable();
    }

    public function supportsOptions(): bool
    {
        return true;
    }

    public function valueRules(CollectionField $field): array
    {
        $values = collect($field->options ?? [])->pluck('value')->map(fn ($v) => (string) $v)->all();

        return ['string', Rule::in($values)];
    }
}
