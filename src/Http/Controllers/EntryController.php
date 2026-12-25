<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Models\Collection;
use DynamicContent\Support\LinkManager;
use DynamicContent\Support\MediaManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EntryController extends Controller
{
    public function index(Request $request, Collection $collection, MediaManager $media, LinkManager $links): Response
    {
        $repository = $collection->entryRepository();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'field' => ['nullable', 'string', Rule::in($collection->fields->pluck('handle'))],
            'sort' => ['nullable', 'string', Rule::in($repository->sortableColumns())],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $filters = [
            'search' => $filters['search'] ?? '',
            'field' => $filters['field'] ?? null,
            'sort' => $filters['sort'] ?? 'id',
            'direction' => $filters['direction'] ?? 'asc',
        ];

        $entries = $repository
            ->search($filters['search'], $filters['field'], $filters['sort'], $filters['direction'])
            ->withQueryString();

        $rows = collect($entries->items())->map(fn ($entry) => $entry->toArray());

        return Inertia::render('dynamic-content/entries/Index', [
            'collection' => $collection->only(['id', 'name', 'handle']),
            'fields' => $collection->fields,
            'entries' => $entries,
            'filters' => $filters,
            'media' => (object) $media->forValues($collection->fields, $rows),
            'links' => (object) $links->forValues($collection->fields, $rows),
        ]);
    }

    public function create(Collection $collection, FieldTypeRegistry $types, MediaManager $media, LinkManager $links): Response
    {
        $values = $collection->entryRepository()->values();

        return Inertia::render('dynamic-content/entries/Form', [
            'collection' => $collection->only(['id', 'name', 'handle']),
            'fields' => $collection->fields,
            'fieldTypes' => $types->toArray(),
            'entry' => null,
            'values' => $values,
            'media' => (object) $media->forValues($collection->fields, [$values]),
            'links' => (object) $links->forValues($collection->fields, [$values]),
        ]);
    }

    public function store(Request $request, Collection $collection): RedirectResponse
    {
        $repository = $collection->entryRepository();
        $entry = $repository->create($repository->validate($request->all()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.entry_created')]);

        return to_route('dynamic-content.entries.edit', [$collection, $entry->getKey()]);
    }

    public function edit(Collection $collection, int $entry, FieldTypeRegistry $types, MediaManager $media, LinkManager $links): Response
    {
        $repository = $collection->entryRepository();
        $model = $repository->findOrFail($entry);

        return Inertia::render('dynamic-content/entries/Form', [
            'collection' => $collection->only(['id', 'name', 'handle']),
            'fields' => $collection->fields,
            'fieldTypes' => $types->toArray(),
            'entry' => $model->only(['id', 'created_at', 'updated_at']),
            'values' => $values = $repository->values($model),
            'media' => (object) $media->forValues($collection->fields, [$values]),
            'links' => (object) $links->forValues($collection->fields, [$values]),
        ]);
    }

    public function update(Request $request, Collection $collection, int $entry): RedirectResponse
    {
        $repository = $collection->entryRepository();
        $repository->update($repository->findOrFail($entry), $repository->validate($request->all()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.entry_updated')]);

        return back();
    }

    public function destroy(Collection $collection, int $entry): RedirectResponse
    {
        $repository = $collection->entryRepository();
        $repository->delete($repository->findOrFail($entry));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.entry_deleted')]);

        return to_route('dynamic-content.entries.index', $collection);
    }
}
