<?php

namespace DynamicContent\Models;

use DynamicContent\Support\MediaManager;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $alt
 * @property string $directory
 * @property bool $public
 * @property string $path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $name
 * @property-read string $extension
 * @property-read string $url
 * @property-read bool $is_image
 * @property-read bool $can_crop
 */
class Media extends Model
{
    /** Extensions shown as images in the dashboard. */
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif', 'bmp'];

    /** Images the browser can crop (canvas can re-encode them). */
    public const CROPPABLE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    protected $table = 'media';

    protected $fillable = ['alt', 'directory', 'public', 'path'];

    protected $attributes = [
        'directory' => '',
        'public' => true,
    ];

    protected $appends = ['name', 'extension', 'url', 'is_image', 'can_crop'];

    protected function casts(): array
    {
        return [
            'public' => 'boolean',
        ];
    }

    public function diskName(): string
    {
        return app(MediaManager::class)->diskName($this->public);
    }

    public function disk(): Filesystem
    {
        return app(MediaManager::class)->disk($this->public);
    }

    /** @return Attribute<string, never> */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => basename($this->path));
    }

    /** @return Attribute<string, never> */
    protected function extension(): Attribute
    {
        return Attribute::get(fn () => strtolower(pathinfo($this->path, PATHINFO_EXTENSION)));
    }

    /** @return Attribute<bool, never> */
    protected function isImage(): Attribute
    {
        return Attribute::get(fn () => in_array($this->extension, self::IMAGE_EXTENSIONS, true));
    }

    /** @return Attribute<bool, never> */
    protected function canCrop(): Attribute
    {
        return Attribute::get(fn () => in_array($this->extension, self::CROPPABLE_EXTENSIONS, true));
    }

    /**
     * Public files use the disk URL (run "php artisan storage:link"),
     * private files are served by an authenticated dashboard route.
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(function () {
            $url = $this->public
                ? $this->disk()->url($this->path)
                : route('dynamic-content.media.file', $this);

            // Bust browser caches after the file was replaced (e.g. cropped).
            return $url.'?v='.($this->updated_at?->timestamp ?? 0);
        });
    }
}
