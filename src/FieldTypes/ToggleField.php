<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

/** An on / off switch. Entries without a value count as off. */
class ToggleField extends FieldType
{
    public function key(): string
    {
        return 'toggle';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.toggle');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->boolean($name)->nullable();
    }

    public function supportsMultiple(): bool
    {
        return false;
    }

    public function valueRules(CollectionField $field): array
    {
        return ['boolean'];
    }

    public function sortExpression(string $column, CollectionField $field): string
    {
        return "coalesce({$column}, false)";
    }

    /** Searching for "1" should not return every entry that is switched on. */
    public function searchesStoredValue(): bool
    {
        return false;
    }

    public function toStorage(mixed $value, CollectionField $field): mixed
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public function fromStorage(mixed $value, CollectionField $field): mixed
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
