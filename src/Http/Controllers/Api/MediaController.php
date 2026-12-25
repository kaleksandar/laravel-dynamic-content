<?php

namespace DynamicContent\Http\Controllers\Api;

use DynamicContent\ContentManager;
use DynamicContent\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class MediaController extends Controller
{
    /** Opened directly in a browser, these can run scripts on the site's own domain. */
    protected const ACTIVE_EXTENSIONS = ['svg', 'svgz', 'xml', 'xsl', 'xslt'];

    public function __construct(protected ContentManager $content) {}

    /** All folders, unless a directory is given ("" is the top folder). */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('api-view-media');

        $filters = $request->validate([
            'directory' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'images' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $media = $this->content->media()->search(
            directory: $request->has('directory') ? (string) ($filters['directory'] ?? '') : null,
            search: $filters['search'] ?? '',
            imagesOnly: $request->boolean('images'),
            public: Gate::allows('api-view-private-media') ? null : true,
            perPage: isset($filters['per_page']) ? (int) $filters['per_page'] : null,
        );

        return response()->json([
            'data' => $media->items(),
            'meta' => [
                'current_page' => $media->currentPage(),
                'last_page' => $media->lastPage(),
                'per_page' => $media->perPage(),
                'total' => $media->total(),
            ],
        ]);
    }

    public function show(Media $media): JsonResponse
    {
        Gate::authorize('api-view-media');
        abort_unless($media->public || Gate::allows('api-view-private-media'), 404);

        return response()->json(['data' => $media]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('api-upload-media');

        $blocked = Gate::allows('manage-media') ? [] : self::ACTIVE_EXTENSIONS;

        $data = $request->validate([
            'files' => ['required', 'array', 'max:50'],
            'files.*' => ['required', ...$this->content->media()->fileRules($blocked)],
            'directory' => ['nullable', 'string', 'max:255'],
            'public' => ['boolean'],
            'alt' => ['nullable', 'string', 'max:1000'],
        ]);

        $media = array_map(fn (UploadedFile $file) => $this->content->media()->store(
            $file,
            $data['directory'] ?? '',
            $request->boolean('public', true),
            $data['alt'] ?? null,
        ), array_values($request->file('files')));

        return response()->json(['data' => $media], 201);
    }

    /** Changes only what is sent. */
    public function update(Request $request, Media $media): JsonResponse
    {
        Gate::authorize('api-update-media', $media);

        $data = $request->validate([
            'alt' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'directory' => ['sometimes', 'nullable', 'string', 'max:255'],
            'public' => ['sometimes', 'required', 'boolean'],
        ]);

        if (array_key_exists('public', $data)) {
            $data['public'] = $request->boolean('public');
        }

        return response()->json(['data' => $this->content->media()->update($media, $data)]);
    }

    public function destroy(Media $media): Response
    {
        Gate::authorize('api-delete-media', $media);

        $this->content->media()->delete($media);

        return response()->noContent();
    }
}
