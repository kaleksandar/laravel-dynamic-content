<?php

namespace DynamicContent\Support;

use Closure;
use DynamicContent\FieldTypes\MediaField;
use DynamicContent\Models\CollectionField;
use DynamicContent\Models\Media;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores media files on the public or private disk and keeps the media
 * table, the files and the entries that reference them in sync.
 */
class MediaManager
{
    public function diskName(bool $public): string
    {
        return $public
            ? config('dynamic-content.media.public_disk', 'public')
            : config('dynamic-content.media.private_disk', 'local');
    }

    public function disk(bool $public): Filesystem
    {
        return Storage::disk($this->diskName($public));
    }

    /**
     * "Products / Shoes " => "products/shoes". Every segment is slugged so
     * folder names are safe on any filesystem and in URLs.
     */
    public function normalizeDirectory(?string $directory): string
    {
        return collect(explode('/', str_replace('\\', '/', (string) $directory)))
            ->map(fn (string $segment) => Str::slug($segment))
            ->filter()
            ->implode('/');
    }

    /**
     * Paginate media by path. A search term matches file names and alt text in every folder.
     *
     * @param  string|null  $directory  files directly in this folder (null = all folders)
     * @param  bool|null  $public  only public or only private files (null = both)
     * @return LengthAwarePaginator<int, Media>
     */
    public function search(
        ?string $directory = null,
        string $search = '',
        bool $imagesOnly = false,
        ?bool $public = null,
        ?int $perPage = null,
    ): LengthAwarePaginator {
        $search = trim($search);

        return Media::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereLike('path', "%{$search}%")
                ->orWhereLike('alt', "%{$search}%")))
            ->when($search === '' && $directory !== null, fn (Builder $query) => $query
                ->where('directory', $this->normalizeDirectory($directory)))
            ->when($imagesOnly, fn (Builder $query) => $query->where(function (Builder $q) {
                foreach (Media::IMAGE_EXTENSIONS as $extension) {
                    $q->orWhereLike('path', "%.{$extension}");
                }
            }))
            ->when($public !== null, fn (Builder $query) => $query->where('public', $public))
            ->orderBy('path')
            ->paginate($perPage ?? config('dynamic-content.media.per_page', 48));
    }

    public function find(int|string $id): ?Media
    {
        return Media::query()->find($id);
    }

    /**
     * Validation rules for an uploaded file: the maximum size, and no executable or script files.
     *
     * @param  list<string>  $blocked  extensions to refuse besides the configured ones
     * @return array<int, mixed>
     */
    public function fileRules(array $blocked = []): array
    {
        $blocked = array_map('strtolower', [...config('dynamic-content.media.blocked_extensions', []), ...$blocked]);

        return [
            'file',
            'max:'.(int) config('dynamic-content.media.max_size', 10240),
            function (string $attribute, mixed $file, Closure $fail) use ($blocked) {
                if (! $file instanceof UploadedFile) {
                    return;
                }

                $extensions = array_filter([
                    strtolower($file->getClientOriginalExtension()),
                    strtolower((string) $file->guessExtension()),
                ]);

                if (array_intersect($extensions, $blocked) !== []) {
                    $fail(__('dynamic-content::validation.file_type'));
                }
            },
        ];
    }

    /** Store an upload. Validate it first, see fileRules(). */
    public function store(UploadedFile $file, string $directory = '', bool $public = true, ?string $alt = null): Media
    {
        $directory = $this->normalizeDirectory($directory);
        $path = $this->uniquePath($directory, $this->baseName($file->getClientOriginalName()), $this->extensionOf($file));

        $this->put($public, $path, $file);

        try {
            return Media::query()->create([
                'alt' => $alt,
                'directory' => $directory,
                'public' => $public,
                'path' => $path,
            ]);
        } catch (\Throwable $e) {
            $this->disk($public)->delete($path);

            throw $e;
        }
    }

    /**
     * Replace the file's contents (e.g. after cropping). When the new file has
     * another format the extension of the path changes with it.
     */
    public function replace(Media $media, UploadedFile $file): Media
    {
        $extension = $this->extensionOf($file);
        $oldPath = $media->path;
        $newPath = $extension === $media->extension
            ? $oldPath
            : $this->uniquePath($media->directory, pathinfo($oldPath, PATHINFO_FILENAME), $extension, $media);

        $this->put($media->public, $newPath, $file);

        if ($newPath !== $oldPath) {
            $media->disk()->delete($oldPath);
        }

        $media->path = $newPath;
        $media->touch();

        return $media;
    }

    /** Store new contents as a new media item next to the original. */
    public function storeCopy(Media $media, UploadedFile $file, string $suffix = 'cropped'): Media
    {
        $path = $this->uniquePath(
            $media->directory,
            pathinfo($media->path, PATHINFO_FILENAME).'-'.$suffix,
            $this->extensionOf($file),
        );

        $this->put($media->public, $path, $file);

        return Media::query()->create([
            'alt' => $media->alt,
            'directory' => $media->directory,
            'public' => $media->public,
            'path' => $path,
        ]);
    }

    /**
     * Update alt text, folder and visibility. Changing the folder or the
     * visibility moves the file.
     *
     * @param  array{alt?: string|null, directory?: string|null, public?: bool}  $attributes
     */
    public function update(Media $media, array $attributes): Media
    {
        $directory = array_key_exists('directory', $attributes)
            ? $this->normalizeDirectory($attributes['directory'])
            : $media->directory;
        $public = $attributes['public'] ?? $media->public;

        $path = $directory === $media->directory
            ? $media->path
            : $this->uniquePath($directory, pathinfo($media->path, PATHINFO_FILENAME), $media->extension, $media);

        if ($path !== $media->path || $public !== $media->public) {
            $this->move($media->public, $media->path, $public, $path);
        }

        $media->fill([
            'alt' => array_key_exists('alt', $attributes) ? $attributes['alt'] : $media->alt,
            'directory' => $directory,
            'public' => $public,
            'path' => $path,
        ])->save();

        return $media;
    }

    /** Delete the file, the record and every entry value that points to it. */
    public function delete(Media $media): void
    {
        DB::transaction(function () use ($media) {
            $this->clearReferences($media);
            $media->delete();
        });

        $media->disk()->delete($media->path);
    }

    /** Set single media values to null and remove multiple values that use this media. */
    public function clearReferences(Media $media): void
    {
        CollectionField::query()
            ->where('type', MediaField::KEY)
            ->with('collection')
            ->get()
            ->each(function (CollectionField $field) use ($media) {
                if ($field->isMultiple()) {
                    DB::table($field->collection->multipleTable())
                        ->where('handle', $field->handle)
                        ->where('value', (string) $media->getKey())
                        ->delete();

                    return;
                }

                DB::table($field->collection->entriesTable())
                    ->where($field->handle, $media->getKey())
                    ->update([$field->handle => null]);
            });
    }

    /**
     * Folders directly inside $directory with the number of files below them.
     *
     * @return list<array{name: string, path: string, count: int}>
     */
    public function subfolders(string $directory): array
    {
        $folders = [];
        $prefix = $directory === '' ? '' : $directory.'/';

        foreach ($this->directoryCounts() as $path => $count) {
            if ($path === '' || ($prefix !== '' && ! str_starts_with($path, $prefix))) {
                continue;
            }

            $name = explode('/', substr($path, strlen($prefix)))[0];
            $folders[$name] ??= ['name' => $name, 'path' => $prefix.$name, 'count' => 0];
            $folders[$name]['count'] += $count;
        }

        ksort($folders, SORT_NATURAL);

        return array_values($folders);
    }

    /**
     * Every folder that contains files, including their parent folders.
     *
     * @return list<string>
     */
    public function directories(): array
    {
        $all = [];

        foreach (array_keys($this->directoryCounts()) as $path) {
            $segments = $path === '' ? [] : explode('/', (string) $path);

            for ($i = 1; $i <= count($segments); $i++) {
                $all[implode('/', array_slice($segments, 0, $i))] = true;
            }
        }

        $all = array_map('strval', array_keys($all));
        sort($all, SORT_NATURAL);

        return $all;
    }

    /** @return array<string, int> */
    protected function directoryCounts(): array
    {
        return Media::query()
            ->selectRaw('directory, count(*) as aggregate')
            ->groupBy('directory')
            ->pluck('aggregate', 'directory')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /**
     * Media referenced by the given entry values, keyed by id.
     *
     * @param  iterable<CollectionField>  $fields
     * @param  iterable<array<string, mixed>>  $rows  entry values keyed by field handle
     * @return array<int, Media>
     */
    public function forValues(iterable $fields, iterable $rows): array
    {
        $handles = collect($fields)->where('type', MediaField::KEY)->pluck('handle');

        if ($handles->isEmpty()) {
            return [];
        }

        $ids = collect($rows)
            ->flatMap(fn ($row) => $handles->flatMap(fn (string $handle) => (array) ($row[$handle] ?? [])))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        return $ids->isEmpty() ? [] : Media::query()->whereKey($ids)->get()->keyBy('id')->all();
    }

    protected function put(bool $public, string $path, UploadedFile $file): void
    {
        $stream = fopen($file->getRealPath(), 'r');

        try {
            if (! $this->disk($public)->writeStream($path, $stream)) {
                throw new RuntimeException("Could not write media file [{$path}].");
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    protected function move(bool $fromPublic, string $from, bool $toPublic, string $to): void
    {
        if ($this->diskName($fromPublic) === $this->diskName($toPublic)) {
            $this->disk($fromPublic)->move($from, $to);

            return;
        }

        $stream = $this->disk($fromPublic)->readStream($from)
            ?? throw new RuntimeException("Media file [{$from}] is missing.");

        try {
            $this->disk($toPublic)->writeStream($to, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $this->disk($fromPublic)->delete($from);
    }

    /** A path in $directory that no media item or file uses yet. */
    protected function uniquePath(string $directory, string $baseName, string $extension, ?Media $ignore = null): string
    {
        $root = trim((string) config('dynamic-content.media.directory', 'media'), '/');
        $folder = implode('/', array_filter([$root, $directory], fn ($part) => $part !== ''));
        $baseName = Str::slug($baseName) ?: 'file';
        $suffix = $extension === '' ? '' : ".{$extension}";

        for ($i = 0; ; $i++) {
            $name = $i === 0 ? $baseName : "{$baseName}-{$i}";
            $path = ltrim("{$folder}/{$name}{$suffix}", '/');

            if ($ignore && $ignore->path === $path) {
                return $path;
            }

            $taken = Media::query()->where('path', $path)->exists()
                || $this->disk(true)->exists($path)
                || $this->disk(false)->exists($path);

            if (! $taken) {
                return $path;
            }
        }
    }

    protected function baseName(string $originalName): string
    {
        return pathinfo($originalName, PATHINFO_FILENAME);
    }

    /** Extension from the file contents, falling back to the client name. */
    protected function extensionOf(UploadedFile $file): string
    {
        $client = strtolower($file->getClientOriginalExtension());
        $guessed = strtolower((string) $file->guessExtension());

        // Keep the client extension when it matches the content (jpeg vs jpg, etc.).
        if ($guessed === '' || $guessed === $client || ($guessed === 'jpg' && $client === 'jpeg')) {
            return $client !== '' ? $client : $guessed;
        }

        // Text based formats (svg, csv, json…) are often guessed as "txt".
        return in_array($guessed, ['txt', 'bin'], true) && $client !== '' ? $client : $guessed;
    }
}
