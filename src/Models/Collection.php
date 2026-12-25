<?php

namespace DynamicContent\Models;

use DynamicContent\Support\EntryRepository;
use DynamicContent\Support\LinkManager;
use DynamicContent\Support\SchemaGuard;
use DynamicContent\Support\SchemaManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $handle
 * @property-read \Illuminate\Database\Eloquent\Collection<int, CollectionField> $fields
 */
class Collection extends Model
{
    protected $table = 'collections';

    protected $fillable = ['name', 'handle'];

    protected static function booted(): void
    {
        // Checked before anything is written, so a refused change leaves no rows behind.
        static::creating(fn () => SchemaGuard::ensureCallerIsAllowed());
        static::deleting(fn () => SchemaGuard::ensureCallerIsAllowed());

        static::created(fn (Collection $collection) => app(SchemaManager::class)->createCollectionTables($collection));
        static::deleted(function (Collection $collection) {
            app(SchemaManager::class)->dropCollectionTables($collection);
            app(LinkManager::class)->clearCollection($collection);
        });
    }

    public static function findByHandle(string $handle): ?self
    {
        return static::query()->where('handle', $handle)->first();
    }

    /** @return HasMany<CollectionField, $this> */
    public function fields(): HasMany
    {
        return $this->hasMany(CollectionField::class)->orderBy('id');
    }

    /** Name of the table that holds single values: entries_{id}. */
    public function entriesTable(): string
    {
        return "entries_{$this->getKey()}";
    }

    /** Name of the table that holds multiple values: entries_{id}_multiple. */
    public function multipleTable(): string
    {
        return "entries_{$this->getKey()}_multiple";
    }

    /**
     * A query builder for this collection's entries.
     *
     * @return Builder<Entry>
     */
    public function entries(): Builder
    {
        return Entry::forCollection($this)->newQuery();
    }

    public function entryRepository(): EntryRepository
    {
        return new EntryRepository($this);
    }
}
