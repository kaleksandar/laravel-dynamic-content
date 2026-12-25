<?php

namespace DynamicContent\Http\Controllers\Api;

use DynamicContent\ContentManager;
use DynamicContent\FieldTypes\CollectionsField;
use DynamicContent\FieldTypes\EntriesField;
use DynamicContent\FieldTypes\MediaField;
use DynamicContent\FieldTypes\UsersField;
use DynamicContent\Models\Collection;
use DynamicContent\Models\Entry;
use DynamicContent\Models\Media;
use DynamicContent\Support\EntryRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EntryController extends Controller
{
    public function __construct(protected ContentManager $content) {}

    public function index(Request $request, string $collection): JsonResponse
    {
        $collection = $this->content->collection($collection);
        Gate::authorize('api-view-entries', $collection);

        $handles = $this->searchableHandles($collection);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'field' => ['nullable', 'string', Rule::in($handles)],
            'sort' => ['nullable', 'string', Rule::in([...EntryRepository::SORTABLE_COLUMNS, ...$handles])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $entries = $collection->entryRepository()->search(
            $filters['search'] ?? null,
            $filters['field'] ?? $handles,
            $filters['sort'] ?? 'id',
            $filters['direction'] ?? 'asc',
            isset($filters['per_page']) ? (int) $filters['per_page'] : null,
        );

        $rows = array_map($this->present(...), $entries->items());

        return response()->json([
            'data' => $rows,
            'media' => $this->mediaFor($collection, $rows),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    public function show(string $collection, int $entry): JsonResponse
    {
        $collection = $this->content->collection($collection);
        Gate::authorize('api-view-entries', $collection);

        return $this->respond($collection->entryRepository()->findOrFail($entry));
    }

    public function store(Request $request, string $collection): JsonResponse
    {
        $collection = $this->content->collection($collection);
        Gate::authorize('api-create-entry', $collection);

        $repository = $collection->entryRepository();

        // Fields that are not sent get their default value, as in the dashboard.
        $entry = $repository->create($repository->validate([...$repository->values(), ...$request->all()]));

        return $this->respond($entry, 201);
    }

    /** Changes only the fields that are sent. */
    public function update(Request $request, string $collection, int $entry): JsonResponse
    {
        $collection = $this->content->collection($collection);
        $repository = $collection->entryRepository();
        $model = $repository->findOrFail($entry);
        Gate::authorize('api-update-entry', [$collection, $model]);

        return $this->respond($repository->update($model, $repository->validateChanges($model, $request->all())));
    }

    public function destroy(string $collection, int $entry): Response
    {
        $collection = $this->content->collection($collection);
        $repository = $collection->entryRepository();
        $model = $repository->findOrFail($entry);
        Gate::authorize('api-delete-entry', [$collection, $model]);

        $repository->delete($model);

        return response()->noContent();
    }

    protected function respond(Entry $entry, int $status = 200): JsonResponse
    {
        $row = $this->present($entry);

        return response()->json(['data' => $row, 'media' => $this->mediaFor($entry->getCollection(), [$row])], $status);
    }

    /** @return array<string, mixed> */
    protected function present(Entry $entry): array
    {
        return [
            ...$entry->only(['id', 'created_at', 'updated_at']),
            ...$entry->getCollection()->entryRepository()->values($entry),
        ];
    }

    /**
     * Media used by the entries, keyed by id. Private files are left out for visitors.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function mediaFor(Collection $collection, array $rows): object
    {
        $media = $this->content->media()->forValues($collection->fields, $rows);

        return (object) (Gate::allows('api-view-private-media')
            ? $media
            : array_filter($media, fn (Media $item) => $item->public));
    }

    /**
     * Links and media are searched and sorted by the names of what they point to, which
     * could reveal users, private files and entries of collections that are not public.
     *
     * @return list<string>
     */
    protected function searchableHandles(Collection $collection): array
    {
        return $collection->fields
            ->whereNotIn('type', [MediaField::KEY, CollectionsField::KEY, EntriesField::KEY, UsersField::KEY])
            ->pluck('handle')
            ->values()
            ->all();
    }
}
