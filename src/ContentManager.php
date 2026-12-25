<?php

namespace DynamicContent;

use DynamicContent\Models\Collection;
use DynamicContent\Models\Entry;
use DynamicContent\Support\EntryRepository;
use DynamicContent\Support\MediaManager;

/**
 * Content for the app's own pages, usually used through the DynamicContent facade.
 * Nothing here checks access: that is up to the calling code.
 */
class ContentManager
{
    public function __construct(protected MediaManager $media) {}

    /** @return \Illuminate\Database\Eloquent\Collection<int, Collection> */
    public function collections(): \Illuminate\Database\Eloquent\Collection
    {
        return Collection::query()->with('fields')->orderByRaw('lower(name)')->orderBy('id')->get();
    }

    /** A collection by handle or id. Fails with a 404 when it does not exist. */
    public function collection(string|int $key): Collection
    {
        // Handles start with a letter, so they are never mistaken for an id.
        return Collection::query()
            ->with('fields')
            ->where(ctype_digit((string) $key) ? 'id' : 'handle', $key)
            ->firstOrFail();
    }

    /** List, find, validate, create, update and delete the entries of a collection. */
    public function entries(string|int|Collection $collection): EntryRepository
    {
        return ($collection instanceof Collection ? $collection : $this->collection($collection))->entryRepository();
    }

    /** One entry. Fails with a 404 when it does not exist. */
    public function entry(string|int|Collection $collection, int|string $id): Entry
    {
        return $this->entries($collection)->findOrFail($id);
    }

    /** List, store, update and delete media. */
    public function media(): MediaManager
    {
        return $this->media;
    }
}
