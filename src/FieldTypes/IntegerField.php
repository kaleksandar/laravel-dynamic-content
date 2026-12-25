<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

class IntegerField extends NumericField
{
    public function key(): string
    {
        return 'integer';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.integer');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->bigInteger($name)->nullable();
    }

    public function valueRules(CollectionField $field): array
    {
        return ['integer'];
    }

    protected function cast(mixed $value): int
    {
        return (int) $value;
    }
}
