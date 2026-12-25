<?php

namespace DynamicContent\FieldTypes;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

class TextField extends FieldType
{
    public function key(): string
    {
        return 'text';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.text');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->text($name)->nullable();
    }
}
