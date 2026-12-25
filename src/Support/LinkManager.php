<?php

namespace DynamicContent\Support;

use Closure;
use DynamicContent\FieldTypes\CollectionsField;
use DynamicContent\FieldTypes\EntriesField;
use DynamicContent\FieldTypes\MediaField;
use DynamicContent\FieldTypes\UsersField;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Models\Entry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Resolves links to collections ("collection_id"), entries
 * ("collection_id:entry_id") and users ("user_id") and clears them when their
 * target is deleted.
 *
 * @phpstan-type Link array{type: string, value: string, label: string, collection: string|null}
 */
class LinkManager
{
    /** Fields that name an entry, in order of preference. */
    public const LABEL_HANDLES = ['name', 'title'];

    /** Links offered per collection (or in total for collections) before searching. */
    public const PICKER_LIMIT = 20;

    /**
     * The application's user model.
     *
     * @return class-string<Model>
     */
    public static function userModel(): string
    {
        return config('auth.providers.users.model');
    }

    /**
     * Split "collection_id:entry_id".
     *
     * @return array{int, int}|null
     */
    public function parseEntry(mixed $value): ?array
    {
        if (! is_string($value) || ! preg_match('/^([1-9]\d{0,17}):([1-9]\d{0,17})$/D', $value, $match)) {
            return null;
        }

        return [(int) $match[1], (int) $match[2]];
    }

    /** The entry a "collection_id:entry_id" value links to. */
    public function findEntry(mixed $value): ?Entry
    {
        if (! $ids = $this->parseEntry($value)) {
            return null;
        }

        return Collection::query()->find($ids[0])?->entryRepository()->find($ids[1]);
    }

    /**
     * Links used by the given entry values, keyed by "type:value" (a user and
     * a collection can have the same id).
     *
     * @param  iterable<CollectionField>  $fields
     * @param  iterable<array<string, mixed>>  $rows  entry values keyed by field handle
     * @return array<string, Link>
     */
    public function forValues(iterable $fields, iterable $rows): array
    {
        $rows = collect($rows);
        $values = fn (string $type) => collect($fields)
            ->where('type', $type)
            ->flatMap(fn (CollectionField $field) => $rows->flatMap(fn ($row) => (array) ($row[$field->handle] ?? [])))
            ->filter()
            ->unique();

        $collectionIds = $values(CollectionsField::KEY);
        $entryIds = $values(EntriesField::KEY)
            ->map(fn ($value) => $this->parseEntry($value))
            ->filter()
            ->groupBy(0)
            ->map(fn ($pairs) => $pairs->pluck(1));

        $userIds = $values(UsersField::KEY);
        $links = [];

        if ($collectionIds->isNotEmpty()) {
            foreach (Collection::query()->findMany($collectionIds) as $collection) {
                $links[] = $this->collectionLink($collection);
            }
        }

        if ($entryIds->isNotEmpty()) {
            foreach (Collection::query()->with('fields')->findMany($entryIds->keys()) as $collection) {
                $entries = $collection->entries()->whereKey($entryIds[$collection->getKey()])->get();

                foreach ($entries as $entry) {
                    $links[] = $this->entryLink($collection, $entry);
                }
            }
        }

        if ($userIds->isNotEmpty()) {
            foreach (self::userModel()::query()->findMany($userIds) as $user) {
                $links[] = $this->userLink($user);
            }
        }

        return collect($links)->keyBy(fn (array $link) => "{$link['type']}:{$link['value']}")->all();
    }

    /**
     * Collections to choose from.
     *
     * @return array{links: list<Link>, more: bool}
     */
    public function browseCollections(string $search = ''): array
    {
        $collections = $this->searchCollections($search)
            ->orderByRaw('lower(name)')
            ->orderBy('id')
            ->limit(self::PICKER_LIMIT + 1)
            ->get();

        return [
            'links' => array_values($collections->take(self::PICKER_LIMIT)->map($this->collectionLink(...))->all()),
            'more' => $collections->count() > self::PICKER_LIMIT,
        ];
    }

    /**
     * Entries to choose from, by collection.
     *
     * @param  array<int, int|string>  $collectionIds  limit to these collections (empty = all)
     * @return array{links: list<Link>, more: bool}
     */
    public function browseEntries(string $search = '', array $collectionIds = []): array
    {
        $links = [];
        $more = false;

        $collections = Collection::query()
            ->with('fields')
            ->when($collectionIds, fn ($query) => $query->whereKey($collectionIds))
            ->orderByRaw('lower(name)')
            ->orderBy('id')
            ->get();

        foreach ($collections as $collection) {
            $entries = $this->searchEntries($collection, $search)->orderBy('id')->limit(self::PICKER_LIMIT + 1)->get();
            $more = $more || $entries->count() > self::PICKER_LIMIT;

            foreach ($entries->take(self::PICKER_LIMIT) as $entry) {
                $links[] = $this->entryLink($collection, $entry);
            }
        }

        return ['links' => $links, 'more' => $more];
    }

    /**
     * Users to choose from.
     *
     * @return array{links: list<Link>, more: bool}
     */
    public function browseUsers(string $search = ''): array
    {
        $users = $this->searchUsers($search)
            ->orderByRaw('lower(name)')
            ->orderBy('id')
            ->limit(self::PICKER_LIMIT + 1)
            ->get();

        return [
            'links' => array_values($users->take(self::PICKER_LIMIT)->map($this->userLink(...))->all()),
            'more' => $users->count() > self::PICKER_LIMIT,
        ];
    }

    /** @return list<string> */
    public function matchingUsers(string $search): array
    {
        return array_values($this->searchUsers($search)->limit(1000)->pluck('id')->map(fn ($id) => (string) $id)->all());
    }

    /** @return list<string> */
    public function matchingCollections(string $search): array
    {
        return array_values($this->searchCollections($search)->limit(1000)->pluck('id')->map(fn ($id) => (string) $id)->all());
    }

    /** @return list<string> */
    public function matchingEntries(string $search): array
    {
        return array_values(Collection::query()->with('fields')->get()
            ->flatMap(fn (Collection $collection) => $this->searchEntries($collection, $search)
                ->limit(1000)
                ->pluck('id')
                ->map(fn ($id) => "{$collection->getKey()}:{$id}"))
            ->take(1000)
            ->all());
    }

    /** SQL for the name of the collection whose id is in $column. */
    public function collectionSortExpression(string $column): string
    {
        return $this->nameSortExpression((new Collection)->getTable(), $column);
    }

    /** SQL for the name of the user whose id is in $column. */
    public function userSortExpression(string $column): string
    {
        return $this->nameSortExpression((new (self::userModel()))->getTable(), $column);
    }

    protected function nameSortExpression(string $table, string $column): string
    {
        $table = $this->wrap($table);

        return "(select lower({$table}.{$this->wrap('name')}) from {$table} where {$table}.{$this->wrap('id')} = {$column})";
    }

    /** SQL for the label of the entry whose "collection_id:entry_id" is in $column. */
    public function entrySortExpression(string $column): string
    {
        $mysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
        [$text, $integer] = $mysql ? ['char', 'unsigned'] : ['varchar', 'bigint'];

        $cases = Collection::query()->with('fields')->get()->map(function (Collection $collection) use ($column, $text, $integer) {
            $table = $this->wrap($collection->entriesTable());
            $prefix = $collection->getKey().':';
            $start = strlen($prefix) + 1;

            $labels = collect($this->labelHandles($collection))
                ->map(fn (string $handle) => "nullif(cast({$table}.{$this->wrap($handle)} as {$text}), '')")
                ->push("cast({$table}.{$this->wrap('id')} as {$text})")
                // SQLite's coalesce() needs at least two arguments.
                ->push("''")
                ->implode(', ');

            return "when {$column} like '{$prefix}%' then (select lower(coalesce({$labels})) from {$table}"
                ." where {$table}.{$this->wrap('id')} = cast(substr({$column}, {$start}) as {$integer}))";
        });

        return $cases->isEmpty() ? "lower({$column})" : "(case {$cases->implode(' ')} end)";
    }

    /** Remove every link to a deleted collection and to its entries. */
    public function clearCollection(Collection $collection): void
    {
        $this->clear(CollectionsField::KEY, fn ($query, string $column) => $query->where($column, (string) $collection->getKey()));
        $this->clear(EntriesField::KEY, fn ($query, string $column) => $query->where($column, 'like', "{$collection->getKey()}:%"));

        // Entries fields can no longer offer the collection.
        CollectionField::query()->where('type', EntriesField::KEY)->get()->each(function (CollectionField $field) use ($collection) {
            $allowed = $field->setting('collections', []);
            $kept = array_values(array_diff($allowed, [(string) $collection->getKey()]));

            if ($kept !== $allowed) {
                $field->update(['settings' => [...$field->settings, 'collections' => $kept]]);
            }
        });
    }

    /** Remove every link to a deleted entry. */
    public function clearEntry(Collection $collection, Entry $entry): void
    {
        $this->clear(EntriesField::KEY, fn ($query, string $column) => $query->where($column, "{$collection->getKey()}:{$entry->getKey()}"));
    }

    /** Remove every link to a deleted user. */
    public function clearUser(Model $user): void
    {
        $this->clear(UsersField::KEY, fn ($query, string $column) => $query->where($column, (string) $user->getKey()));
    }

    /** Set matching single values to null and remove matching multiple values. */
    protected function clear(string $type, Closure $where): void
    {
        CollectionField::query()
            ->where('type', $type)
            ->whereHas('collection')
            ->with('collection')
            ->get()
            ->each(function (CollectionField $field) use ($where) {
                if ($field->isMultiple()) {
                    $where(DB::table($field->collection->multipleTable())->where('handle', $field->handle), 'value')->delete();

                    return;
                }

                $where(DB::table($field->collection->entriesTable()), $field->handle)->update([$field->handle => null]);
            });
    }

    /** @return Builder<Collection> */
    protected function searchCollections(string $search): Builder
    {
        return Collection::query()->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"));
    }

    /**
     * Users whose name contains the term, or whose id is the term.
     *
     * @return Builder<Model>
     */
    protected function searchUsers(string $search): Builder
    {
        return self::userModel()::query()->when($search !== '', fn ($query) => $query->where(
            fn ($query) => $query->where('id', $this->searchedId($search))->orWhereLike('name', "%{$search}%"),
        ));
    }

    /** The id in a term like "12" or "#12", or 0. */
    protected function searchedId(string $search): int
    {
        $id = ltrim($search, '#');

        return preg_match('/^[1-9]\d{0,17}$/D', $id) ? (int) $id : 0;
    }

    /**
     * Entries whose name or title contains the term, or whose id is the term.
     *
     * @return Builder<Entry>
     */
    protected function searchEntries(Collection $collection, string $search): Builder
    {
        return $collection->entries()->when($search !== '', fn ($query) => $query->where(function ($query) use ($collection, $search) {
            $query->where('id', $this->searchedId($search));

            foreach ($this->labelHandles($collection) as $handle) {
                $query->orWhereLike($handle, "%{$search}%");
            }
        }));
    }

    /**
     * Columns that can name an entry. Multiple fields have no column, and
     * media and links only hold ids.
     *
     * @return list<string>
     */
    protected function labelHandles(Collection $collection): array
    {
        $fields = $collection->fields
            ->reject(fn (CollectionField $field) => $field->isMultiple()
                || in_array($field->type, [MediaField::KEY, CollectionsField::KEY, EntriesField::KEY, UsersField::KEY], true))
            ->pluck('handle')
            ->all();

        return array_values(array_intersect(self::LABEL_HANDLES, $fields));
    }

    /** @return Link */
    protected function collectionLink(Collection $collection): array
    {
        return [
            'type' => CollectionsField::KEY,
            'value' => (string) $collection->getKey(),
            'label' => filled($collection->name) ? $collection->name : "#{$collection->getKey()}",
            'collection' => null,
        ];
    }

    /** @return Link */
    protected function userLink(Model $user): array
    {
        $name = $user->getAttribute('name');

        return [
            'type' => UsersField::KEY,
            'value' => (string) $user->getKey(),
            'label' => filled($name) ? $name : "#{$user->getKey()}",
            'collection' => null,
        ];
    }

    /** @return Link */
    protected function entryLink(Collection $collection, Entry $entry): array
    {
        $label = collect($this->labelHandles($collection))
            ->map(fn (string $handle) => (string) $entry->getAttribute($handle))
            ->first(fn (string $label) => filled($label));

        return [
            'type' => EntriesField::KEY,
            'value' => "{$collection->getKey()}:{$entry->getKey()}",
            'label' => $label ?? "#{$entry->getKey()}",
            'collection' => $collection->name,
        ];
    }

    protected function wrap(string $identifier): string
    {
        return DB::connection()->getQueryGrammar()->wrap($identifier);
    }
}
