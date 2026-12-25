<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\Models\Media;
use DynamicContent\Support\MediaManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function __construct(protected MediaManager $media) {}

    /** Media library: folders and files of one folder, or search results across all folders. */
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('dynamic-content/media/Index', [
            ...$this->listing($filters, config('dynamic-content.media.per_page', 48)),
            'directories' => $this->media->directories(),
            'maxSize' => (int) config('dynamic-content.media.max_size', 10240),
        ]);
    }

    /** JSON version of the library for the media picker in entry forms. */
    public function browse(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $filters['images'] = $request->boolean('images');

        return response()->json([
            ...$this->listing($filters, 24),
            'maxSize' => (int) config('dynamic-content.media.max_size', 10240),
        ]);
    }

    /** Media items by id (for showing the selected media in entry forms). */
    public function lookup(Request $request): JsonResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ])['ids'];

        return response()->json(Media::query()->whereKey($ids)->get()->keyBy('id'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'files' => ['required', 'array', 'max:50'],
            'files.*' => ['required', ...$this->media->fileRules()],
            'directory' => ['nullable', 'string', 'max:255'],
            'public' => ['boolean'],
        ], [
            'files.required' => __('dynamic-content::validation.files_required'),
        ]);

        $public = $request->boolean('public', true);
        $directory = $this->media->normalizeDirectory($data['directory'] ?? '');

        $items = collect($request->file('files'))
            ->map(fn (UploadedFile $file) => $this->media->store($file, $directory, $public));

        if ($request->wantsJson()) {
            return response()->json($items->values());
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => trans_choice('dynamic-content::messages.media_uploaded', $items->count()),
        ]);

        return back();
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:1000'],
            'directory' => ['nullable', 'string', 'max:255'],
            'public' => ['required', 'boolean'],
        ]);

        $this->media->update($media, [
            'alt' => $data['alt'] ?? null,
            'directory' => $data['directory'] ?? '',
            'public' => (bool) $data['public'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.media_updated')]);

        return back();
    }

    /**
     * Save an image cropped in the browser, replacing the file or as a copy
     * (the server has no image library, so the browser does the cropping).
     */
    public function crop(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->can_crop, 422, __('dynamic-content::messages.media_not_croppable'));

        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('dynamic-content.media.max_size', 10240)],
            'copy' => ['boolean'],
        ]);

        DB::transaction(fn () => $request->boolean('copy')
            ? $this->media->storeCopy($media, $request->file('file'))
            : $this->media->replace($media, $request->file('file')));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $request->boolean('copy') ? __('dynamic-content::messages.media_copy_saved') : __('dynamic-content::messages.media_cropped'),
        ]);

        return back();
    }

    public function destroy(Media $media): RedirectResponse
    {
        $this->media->delete($media);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.media_deleted')]);

        return back();
    }

    /** Serve a file (private files are only reachable through this route). */
    public function file(Request $request, Media $media): StreamedResponse
    {
        abort_unless($media->disk()->exists($media->path), 404);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ];

        return $request->boolean('download')
            ? $media->disk()->download($media->path, $media->name, $headers)
            : $media->disk()->response($media->path, $media->name, $headers);
    }

    /** @return array{directory: string, search: string, images?: bool} */
    protected function filters(Request $request): array
    {
        $filters = $request->validate([
            'directory' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'directory' => $this->media->normalizeDirectory($filters['directory'] ?? ''),
            'search' => trim($filters['search'] ?? ''),
        ];
    }

    /**
     * @param  array{directory: string, search: string, images?: bool}  $filters
     * @return array<string, mixed>
     */
    protected function listing(array $filters, int $perPage): array
    {
        $searching = $filters['search'] !== '';

        $media = $this->media
            ->search($filters['directory'], $filters['search'], $filters['images'] ?? false, perPage: $perPage)
            ->withQueryString();

        return [
            'media' => $media,
            'folders' => $searching ? [] : $this->media->subfolders($filters['directory']),
            'filters' => ['directory' => $filters['directory'], 'search' => $filters['search']],
        ];
    }
}
