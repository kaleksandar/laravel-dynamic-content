<?php

namespace DynamicContent\Facades;

use DynamicContent\ContentManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Database\Eloquent\Collection<int, \DynamicContent\Models\Collection> collections()
 * @method static \DynamicContent\Models\Collection collection(string|int $key)
 * @method static \DynamicContent\Support\EntryRepository entries(string|int|\DynamicContent\Models\Collection $collection)
 * @method static \DynamicContent\Models\Entry entry(string|int|\DynamicContent\Models\Collection $collection, int|string $id)
 * @method static \DynamicContent\Support\MediaManager media()
 *
 * @see ContentManager
 */
class DynamicContent extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ContentManager::class;
    }
}
