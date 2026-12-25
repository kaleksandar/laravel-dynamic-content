<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;

/** Shared behaviour of the types that store a number. */
abstract class NumericField extends FieldType
{
    abstract protected function cast(mixed $value): int|float;

    public function valueRules(CollectionField $field): array
    {
        return ['numeric'];
    }

    /** Multiple values are stored as text, so they need a cast to sort numerically. */
    public function sortExpression(string $column, CollectionField $field): string
    {
        return $field->isMultiple() ? "cast({$column} as decimal(30, 10))" : $column;
    }

    public function toStorage(mixed $value, CollectionField $field): mixed
    {
        return is_numeric($value) ? $this->cast($value) : null;
    }

    public function fromStorage(mixed $value, CollectionField $field): mixed
    {
        return is_numeric($value) ? $this->cast($value) : null;
    }
}
