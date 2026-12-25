<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Http\Requests\CollectionFieldRequest;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Support\ValidationRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CollectionFieldController extends Controller
{
    /** Fields tab of the collection settings. */
    public function index(Collection $collection, FieldTypeRegistry $types): Response
    {
        return Inertia::render('dynamic-content/collections/Fields', [
            'collection' => $collection->only(['id', 'name', 'handle']),
            'fields' => $collection->fields()->get(),
            'fieldTypes' => $types->toArray(),
            'validationRules' => ValidationRules::toArray(),
        ]);
    }

    public function store(CollectionFieldRequest $request, Collection $collection): RedirectResponse
    {
        DB::transaction(fn () => $collection->fields()->create($request->fieldData()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.field_added')]);

        return back();
    }

    public function update(CollectionFieldRequest $request, Collection $collection, CollectionField $field): RedirectResponse
    {
        DB::transaction(fn () => $field->update($request->fieldData()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.field_updated')]);

        return back();
    }

    public function destroy(Collection $collection, CollectionField $field): RedirectResponse
    {
        DB::transaction(fn () => $field->delete());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.field_deleted')]);

        return back();
    }
}
