<?php

use DynamicContent\Http\Controllers\Api\CollectionController;
use DynamicContent\Http\Controllers\Api\EntryController;
use DynamicContent\Http\Controllers\Api\MediaController;
use DynamicContent\Http\Middleware\AcceptJson;
use Illuminate\Support\Facades\Route;

// JSON endpoints for the website. Access is checked in the controllers, by the "api-*" gates.
// {collection} is a handle or an id.
Route::middleware([AcceptJson::class, ...config('dynamic-content.api.middleware', ['web'])])
    ->prefix(config('dynamic-content.api.prefix', 'api/content'))
    ->name('dynamic-content.api.')
    ->group(function () {
        Route::get('collections', [CollectionController::class, 'index'])->name('collections.index');
        Route::get('collections/{collection}', [CollectionController::class, 'show'])->name('collections.show');

        Route::get('collections/{collection}/entries', [EntryController::class, 'index'])->name('entries.index');
        Route::post('collections/{collection}/entries', [EntryController::class, 'store'])->name('entries.store');
        Route::get('collections/{collection}/entries/{entry}', [EntryController::class, 'show'])
            ->whereNumber('entry')->name('entries.show');
        Route::match(['put', 'patch'], 'collections/{collection}/entries/{entry}', [EntryController::class, 'update'])
            ->whereNumber('entry')->name('entries.update');
        Route::delete('collections/{collection}/entries/{entry}', [EntryController::class, 'destroy'])
            ->whereNumber('entry')->name('entries.destroy');

        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::get('media/{media}', [MediaController::class, 'show'])->whereNumber('media')->name('media.show');
        Route::match(['put', 'patch'], 'media/{media}', [MediaController::class, 'update'])->whereNumber('media')->name('media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->whereNumber('media')->name('media.destroy');
    });
