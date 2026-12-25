<?php

use DynamicContent\Http\Controllers\CollectionController;
use DynamicContent\Http\Controllers\CollectionFieldController;
use DynamicContent\Http\Controllers\EntryController;
use DynamicContent\Http\Controllers\LinkController;
use DynamicContent\Http\Controllers\MarkdownController;
use DynamicContent\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::middleware(config('dynamic-content.routes.middleware'))
    ->prefix(config('dynamic-content.routes.prefix'))
    ->name('dynamic-content.')
    ->group(function () {
        Route::resource('collections', CollectionController::class)
            ->only(['index', 'store', 'edit', 'update', 'destroy'])
            ->middleware('can:manage-collections');

        Route::scopeBindings()->middleware('can:manage-collections')->group(function () {
            Route::get('collections/{collection}/fields', [CollectionFieldController::class, 'index'])->name('fields.index');
            Route::post('collections/{collection}/fields', [CollectionFieldController::class, 'store'])->name('fields.store');
            Route::put('collections/{collection}/fields/{field}', [CollectionFieldController::class, 'update'])->name('fields.update');
            Route::delete('collections/{collection}/fields/{field}', [CollectionFieldController::class, 'destroy'])->name('fields.destroy');
        });

        Route::middleware('can:manage-entries')->group(function () {
            Route::get('collections/{collection}/entries', [EntryController::class, 'index'])->name('entries.index');
            Route::get('collections/{collection}/entries/create', [EntryController::class, 'create'])->name('entries.create');
            Route::post('collections/{collection}/entries', [EntryController::class, 'store'])->name('entries.store');
            Route::get('collections/{collection}/entries/{entry}/edit', [EntryController::class, 'edit'])
                ->whereNumber('entry')->name('entries.edit');
            Route::put('collections/{collection}/entries/{entry}', [EntryController::class, 'update'])
                ->whereNumber('entry')->name('entries.update');
            Route::delete('collections/{collection}/entries/{entry}', [EntryController::class, 'destroy'])
                ->whereNumber('entry')->name('entries.destroy');

            Route::post('markdown/preview', [MarkdownController::class, 'preview'])->name('markdown.preview');

            Route::get('links', [LinkController::class, 'index'])->name('links.index');

            // Entry forms need these to show and pick existing files.
            Route::get('media/browse', [MediaController::class, 'browse'])->name('media.browse');
            Route::get('media/lookup', [MediaController::class, 'lookup'])->name('media.lookup');
        });

        Route::middleware('can:manage-media')->group(function () {
            Route::get('media', [MediaController::class, 'index'])->name('media.index');
            Route::post('media', [MediaController::class, 'store'])->name('media.store');
            Route::put('media/{media}', [MediaController::class, 'update'])->whereNumber('media')->name('media.update');
            Route::post('media/{media}/crop', [MediaController::class, 'crop'])->whereNumber('media')->name('media.crop');
            Route::delete('media/{media}', [MediaController::class, 'destroy'])->whereNumber('media')->name('media.destroy');
        });

        // Open to every signed-in user: the app may show private files on its own pages.
        Route::get('media/{media}/file', [MediaController::class, 'file'])->whereNumber('media')->name('media.file');
    });
