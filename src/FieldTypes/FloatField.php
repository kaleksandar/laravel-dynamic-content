<?php

namespace DynamicContent\FieldTypes;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

class FloatField extends NumericField
{
    public function key(): string
    {
        return 'float';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.float');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->double($name)->nullable();
    }

    protected function cast(mixed $value): float
    {
        return (float) $value;
    }
}
