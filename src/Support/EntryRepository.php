<?php

namespace DynamicContent\Support;

use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Models\Entry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Reads and writes entries of a collection, splitting values between
 * entries_{id} (single values) and entries_{id}_multiple (multiple values).
 */
class EntryRepository
{
    public function __construct(protected Collection $collection)
    {
        $collection->loadMissing('fields');
    }

    /** Columns entries can always be sorted by, besides field handles. */
    public const SORTABLE_COLUMNS = ['id', 'created_at', 'updated_at'];

    /** @return LengthAwarePaginator<int, Entry> */
    public function paginate(?int $perPage = null): LengthAwarePaginator
    {
        return $this->search(perPage: $perPage);
    }

    /**
     * Paginate entries, optionally filtered by a search term and sorted by a column or field.
     *
     * @param  string|null  $search  matched (contains, case-insensitive) against field values;
     *                               for select fields the option labels match too
     * @param  string|list<string>|null  $field  limit the search to these field handles (null = all fields)
     * @param  string  $sort  "id", "created_at", "updated_at" or a field handle
     * @return LengthAwarePaginator<int, Entry>
     */
    public function search(
        ?string $search = null,
        string|array|null $field = null,
        string $sort = 'id',
        string $direction = 'asc',
        ?int $perPage = null,
    ): LengthAwarePaginator {
        $query = $this->collection->entries();

        if (filled($search)) {
            $this->applySearch($query, trim($search), $field);
        }

        $this->applySort($query, $sort, strtolower($direction) === 'desc' ? 'desc' : 'asc');

        $paginator = $query->paginate($perPage ?? config('dynamic-content.entries_per_page', 25));

        $this->hydrate($paginator->getCollection());

        return $paginator;
    }

    /** @return list<string> */
    public function sortableColumns(): array
    {
        $handles = $this->collection->fields->map(fn (CollectionField $field) => $field->handle)->values()->all();

        return [...self::SORTABLE_COLUMNS, ...$handles];
    }

    /**
     * @param  Builder<Entry>  $query
     * @param  string|list<string>|null  $handles
     */
    protected function applySearch($query, string $search, string|array|null $handles): void
    {
        $fields = $this->collection->fields
            ->when($handles !== null, fn ($fields) => $fields->whereIn('handle', (array) $handles));

        if ($fields->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $entriesTable = $this->collection->entriesTable();
        $multipleTable = $this->collection->multipleTable();

        $query->where(function ($query) use ($fields, $search, $entriesTable, $multipleTable) {
            // Match nothing when none of the fields can be searched.
            $query->whereRaw('1 = 0');

            foreach ($fields as $field) {
                // E.g. select option labels or media file names.
                $optionValues = $field->fieldType()->matchingValues($search, $field);

                if (! $field->fieldType()->searchesStoredValue() && ! $optionValues) {
                    continue;
                }

                $matches = fn ($q, string $column) => $q
                    ->when($field->fieldType()->searchesStoredValue(), fn ($q) => $q->orWhereLike($column, "%{$search}%"))
                    ->when($optionValues, fn ($q) => $q->orWhereIn($column, $optionValues));

                if ($field->isMultiple()) {
                    $query->orWhereIn("{$entriesTable}.id", function ($sub) use ($multipleTable, $field, $matches) {
                        $sub->select('entry_id')->from($multipleTable)
                            ->where('handle', $field->handle)
                            ->where(fn ($q) => $matches($q, 'value'));
                    });

                    continue;
                }

                $matches($query, "{$entriesTable}.{$field->handle}");
            }
        });
    }

    /**
     * Identifiers in the expressions are wrapped by the grammar, handles are
     * validated against /^[a-z][a-z0-9_]*$/ and the direction is whitelisted.
     *
     * @param  Builder<Entry>  $query
     * @param  'asc'|'desc'  $direction
     */
    protected function applySort($query, string $sort, string $direction): void
    {
        $entriesTable = $this->collection->entriesTable();
        $field = $this->collection->fields->firstWhere('handle', $sort);
        $grammar = $query->getQuery()->getGrammar();

        if ($field?->isMultiple()) {
            // Sort multiple fields by their smallest value.
            $expression = $field->fieldType()->sortExpression($grammar->wrap('value'), $field);

            $query->orderBy(
                DB::table($this->collection->multipleTable())
                    ->select(new Expression("min({$expression})"))
                    ->whereColumn('entry_id', "{$entriesTable}.id")
                    ->where('handle', $field->handle),
                $direction,
            );
        } elseif ($field) {
            $expression = $field->fieldType()->sortExpression($grammar->wrap("{$entriesTable}.{$field->handle}"), $field);

            $query->orderBy(new Expression($expression), $direction);
        } elseif (in_array($sort, self::SORTABLE_COLUMNS, true)) {
            $query->orderBy("{$entriesTable}.{$sort}", $direction);
        }

        // Tie-breaker for equal values (and fallback for unknown sort keys): id ascending.
        if ($sort !== 'id') {
            $query->orderBy("{$entriesTable}.id");
        }
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Entry> */
    public function all(): \Illuminate\Database\Eloquent\Collection
    {
        $entries = $this->collection->entries()->orderBy('id')->get();
        $this->hydrate($entries);

        return $entries;
    }

    public function find(int|string $id): ?Entry
    {
        $entry = $this->collection->entries()->find($id);

        if ($entry) {
            $this->hydrate([$entry]);
        }

        return $entry;
    }

    public function findOrFail(int|string $id): Entry
    {
        return $this->find($id) ?? throw (new ModelNotFoundException)->setModel(Entry::class, [$id]);
    }

    /**
     * Values of every field keyed by handle (defaults when $entry is null).
     *
     * @return array<string, mixed>
     */
    public function values(?Entry $entry = null): array
    {
        return $this->collection->fields
            ->mapWithKeys(fn (CollectionField $field) => [
                $field->handle => $entry ? $entry->value($field->handle) : $field->defaultValue(),
            ])
            ->all();
    }

    /**
     * Validation rules for all fields of the collection.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->collection->fields->flatMap(fn (CollectionField $field) => $field->rules())->all();
    }

    /**
     * Attribute names used in validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->collection->fields->flatMap(fn (CollectionField $field) => [
            $field->handle => $field->name,
            $field->handle.'.*' => $field->name,
        ])->all();
    }

    /**
     * Validate raw input against the collection's field rules.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validate(array $input): array
    {
        return Validator::make($input, $this->rules(), [], $this->attributes())->validate();
    }

    /**
     * Validate only the fields in the input, for changing part of an entry. Rules that
     * look at other fields (e.g. required_with) see the current values of the entry.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validateChanges(Entry $entry, array $input): array
    {
        $rules = $this->collection->fields
            ->filter(fn (CollectionField $field) => array_key_exists($field->handle, $input))
            ->flatMap(fn (CollectionField $field) => $field->rules())
            ->all();

        return Validator::make([...$this->values($entry), ...$input], $rules, [], $this->attributes())->validate();
    }

    /** @param array<string, mixed> $values */
    public function create(array $values): Entry
    {
        return $this->save(Entry::forCollection($this->collection), $values);
    }

    /** @param array<string, mixed> $values */
    public function update(Entry $entry, array $values): Entry
    {
        return $this->save($entry, $values);
    }

    public function delete(Entry $entry): void
    {
        DB::transaction(function () use ($entry) {
            DB::table($this->collection->multipleTable())->where('entry_id', $entry->getKey())->delete();
            $entry->delete();
        });
    }

    /** @param array<string, mixed> $values */
    protected function save(Entry $entry, array $values): Entry
    {
        return DB::transaction(function () use ($entry, $values) {
            $fields = $this->collection->fields;

            foreach ($fields->reject->isMultiple() as $field) {
                if (array_key_exists($field->handle, $values)) {
                    $entry->setAttribute($field->handle, $field->fieldType()->toStorage($values[$field->handle], $field));
                }
            }

            // Make sure timestamps change even when only multiple values changed.
            if ($entry->exists && ! $entry->isDirty()) {
                $entry->touch();
            } else {
                $entry->save();
            }

            $table = DB::table($this->collection->multipleTable());

            foreach ($fields->filter->isMultiple() as $field) {
                if (! array_key_exists($field->handle, $values)) {
                    continue;
                }

                $table->clone()->where('entry_id', $entry->getKey())->where('handle', $field->handle)->delete();

                $rows = collect((array) ($values[$field->handle] ?? []))
                    ->map(fn ($value) => $field->fieldType()->toStorage($value, $field))
                    ->reject(fn ($value) => $value === null)
                    ->map(fn ($value) => [
                        'collection_id' => $this->collection->getKey(),
                        'entry_id' => $entry->getKey(),
                        'handle' => $field->handle,
                        'value' => $value,
                    ]);

                if ($rows->isNotEmpty()) {
                    $table->clone()->insert($rows->values()->all());
                }
            }

            return $this->find($entry->getKey());
        });
    }

    /**
     * Attach the collection, cast single values and load multiple values.
     *
     * @param  iterable<Entry>  $entries
     */
    protected function hydrate(iterable $entries): void
    {
        foreach ($entries as $entry) {
            $entry->setCollection($this->collection);

            foreach ($this->collection->fields->reject->isMultiple() as $field) {
                $entry->setRawAttributes(
                    [...$entry->getAttributes(), $field->handle => $field->fieldType()->fromStorage($entry->getAttribute($field->handle), $field)],
                    true,
                );
            }
        }

        Entry::loadMultipleValues($this->collection, $entries);
    }
}
