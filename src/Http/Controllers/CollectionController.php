<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\Http\Requests\CollectionRequest;
use DynamicContent\Models\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CollectionController extends Controller
{
    public function index(): Response
    {
        $collections = Collection::query()
            ->withCount('fields')
            ->orderByRaw('lower(name)')
            ->orderBy('id')
            ->get()
            ->map(fn (Collection $collection) => [
                ...$collection->only(['id', 'name', 'handle', 'fields_count', 'created_at']),
                'entries_count' => $collection->entries()->count(),
            ]);

        return Inertia::render('dynamic-content/collections/Index', [
            'collections' => $collections,
        ]);
    }

    public function store(CollectionRequest $request): RedirectResponse
    {
        $collection = DB::transaction(fn () => Collection::create($request->validated()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.collection_created')]);

        return to_route('dynamic-content.fields.index', $collection);
    }

    /** General settings tab. */
    public function edit(Collection $collection): Response
    {
        return Inertia::render('dynamic-content/collections/Settings', [
            'collection' => $collection->only(['id', 'name', 'handle']),
            'entriesCount' => $collection->entries()->count(),
        ]);
    }

    public function update(CollectionRequest $request, Collection $collection): RedirectResponse
    {
        $collection->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.collection_updated')]);

        return back();
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        DB::transaction(fn () => $collection->delete());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.collection_deleted')]);

        return to_route('dynamic-content.collections.index');
    }
}
