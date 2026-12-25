<?php

namespace DynamicContent\FieldTypes;

use Closure;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Support\LinkManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

/**
 * Links to entries of any collection. Stores "collection_id:entry_id".
 */
class EntriesField extends FieldType
{
    public const KEY = 'entries';

    public function __construct(protected LinkManager $links) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.entries');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->string($name)->nullable();
    }

    public function settings(): array
    {
        return [
            'collections' => [
                'label' => __('dynamic-content::fields.settings.collections'),
                'type' => 'multiselect',
                'options' => fn () => Collection::query()->orderByRaw('lower(name)')->orderBy('id')->pluck('name', 'id')->all(),
                'help' => __('dynamic-content::fields.settings.collections_help'),
            ],
        ];
    }

    public function valueRules(CollectionField $field): array
    {
        return [
            'string',
            function (string $attribute, mixed $value, Closure $fail) use ($field) {
                if (! $this->links->findEntry($value)) {
                    $fail(__('dynamic-content::validation.link_invalid'));

                    return;
                }

                $allowed = $field->setting('collections', []);

                if ($allowed && ! in_array((string) $this->links->parseEntry($value)[0], $allowed, true)) {
                    $fail(__('dynamic-content::validation.link_collection'));
                }
            },
        ];
    }

    /** Sort by the name or title of the linked entry. */
    public function sortExpression(string $column, CollectionField $field): string
    {
        return $this->links->entrySortExpression($column);
    }

    public function matchingValues(string $search, CollectionField $field): array
    {
        return $this->links->matchingEntries($search);
    }

    public function toStorage(mixed $value, CollectionField $field): mixed
    {
        return $this->fromStorage($value, $field);
    }

    /** Anything that is not an entry link (e.g. left over from another field type) is dropped. */
    public function fromStorage(mixed $value, CollectionField $field): mixed
    {
        return $this->links->parseEntry($value) ? $value : null;
    }
}
