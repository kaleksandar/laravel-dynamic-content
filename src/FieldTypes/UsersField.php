<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;
use DynamicContent\Support\LinkManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Validation\Rule;

/**
 * Links to users. Stores the user id.
 */
class UsersField extends FieldType
{
    public const KEY = 'users';

    public function __construct(protected LinkManager $links) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.users');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->unsignedBigInteger($name)->nullable();
    }

    public function valueRules(CollectionField $field): array
    {
        return ['integer', Rule::exists(LinkManager::userModel(), 'id')];
    }

    /** Sort by the name of the linked user. */
    public function sortExpression(string $column, CollectionField $field): string
    {
        return $this->links->userSortExpression($column);
    }

    public function matchingValues(string $search, CollectionField $field): array
    {
        return $this->links->matchingUsers($search);
    }

    public function toStorage(mixed $value, CollectionField $field): mixed
    {
        return $this->fromStorage($value, $field);
    }

    /** Anything that is not an id (e.g. left over from another field type) is dropped. */
    public function fromStorage(mixed $value, CollectionField $field): mixed
    {
        return is_scalar($value) && preg_match('/^[1-9]\d*$/', (string) $value) ? (int) $value : null;
    }
}
