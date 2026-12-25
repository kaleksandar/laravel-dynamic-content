<?php

namespace DynamicContent\Models;

use DynamicContent\Support\LinkManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * An entry of a collection. The table (entries_{collection_id}) is set at runtime,
 * so always obtain instances through Entry::forCollection() or $collection->entries().
 *
 * Single values are regular attributes; multiple values live in entries_{id}_multiple
 * and are loaded with loadMultipleValues() / EntryRepository.
 */
class Entry extends Model
{
    protected $guarded = ['id'];

    protected ?Collection $collectionModel = null;

    /** @var array<string, array<int, mixed>> */
    protected array $multipleValues = [];

    protected static function booted(): void
    {
        static::deleted(function (Entry $entry) {
            if ($collection = $entry->getCollection()) {
                DB::table($collection->multipleTable())->where('entry_id', $entry->getKey())->delete();
                app(LinkManager::class)->clearEntry($collection, $entry);
            }
        });
    }

    public static function forCollection(Collection $collection): self
    {
        $entry = new self;
        $entry->setCollection($collection);

        return $entry;
    }

    public function setCollection(Collection $collection): static
    {
        $this->collectionModel = $collection;
        $this->setTable($collection->entriesTable());

        return $this;
    }

    public function getCollection(): ?Collection
    {
        return $this->collectionModel;
    }

    /** Keep the collection when Eloquent clones / hydrates models. */
    public function newInstance($attributes = [], $exists = false): static
    {
        $model = parent::newInstance($attributes, $exists);

        if ($this->collectionModel) {
            $model->setCollection($this->collectionModel);
        }

        return $model;
    }

    /** @param array<string, array<int, mixed>> $values */
    public function setMultipleValues(array $values): static
    {
        $this->multipleValues = $values;

        return $this;
    }

    /** @return array<string, array<int, mixed>> */
    public function getMultipleValues(): array
    {
        return $this->multipleValues;
    }

    /** Read any field value (single or multiple) by handle. */
    public function value(string $handle): mixed
    {
        return array_key_exists($handle, $this->multipleValues)
            ? $this->multipleValues[$handle]
            : $this->getAttribute($handle);
    }

    /**
     * Eager load multiple values for a set of entries using one query.
     *
     * @param  iterable<Entry>  $entries
     */
    public static function loadMultipleValues(Collection $collection, iterable $entries): void
    {
        $entries = collect($entries);
        $fields = $collection->fields->filter->isMultiple()->keyBy('handle');

        if ($entries->isEmpty()) {
            return;
        }

        $rows = $fields->isEmpty() ? collect() : DB::table($collection->multipleTable())
            ->whereIn('entry_id', $entries->map(fn (Entry $entry) => $entry->getKey())->all())
            ->whereIn('handle', $fields->keys())
            ->orderBy('id')
            ->get()
            ->groupBy('entry_id');

        foreach ($entries as $entry) {
            $values = $fields->map(fn () => [])->all();

            foreach ($rows->get($entry->getKey(), []) as $row) {
                $field = $fields[$row->handle];
                $values[$row->handle][] = $field->fieldType()->fromStorage($row->value, $field);
            }

            $entry->setMultipleValues($values);
        }
    }

    public function toArray(): array
    {
        return [...parent::toArray(), ...$this->multipleValues];
    }
}
