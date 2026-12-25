<?php

namespace DynamicContent\Http\Controllers\Api;

use DynamicContent\ContentManager;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class CollectionController extends Controller
{
    public function __construct(protected ContentManager $content) {}

    /** The collections the visitor can read or add entries to. */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->content->collections()
                ->filter(fn (Collection $collection) => $this->visible($collection))
                ->map($this->present(...))
                ->values(),
        ]);
    }

    public function show(string $collection): JsonResponse
    {
        $collection = $this->content->collection($collection);
        abort_unless($this->visible($collection), 403);

        return response()->json(['data' => $this->present($collection)]);
    }

    protected function visible(Collection $collection): bool
    {
        return Gate::any(['api-view-entries', 'api-create-entry'], [$collection]);
    }

    /** @return array<string, mixed> */
    protected function present(Collection $collection): array
    {
        return [
            ...$collection->only(['id', 'name', 'handle']),
            'fields' => $collection->fields->map(fn (CollectionField $field) => [
                ...$field->only(['name', 'handle', 'instructions', 'type', 'options']),
                'multiple' => $field->isMultiple(),
                'required' => in_array('required', $field->validation ?? [], true),
            ])->values(),
        ];
    }
}
