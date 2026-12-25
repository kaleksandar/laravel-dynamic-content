<?php

namespace DynamicContent\FieldTypes;

use Closure;
use DynamicContent\Models\CollectionField;
use DynamicContent\Models\Media;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Validation\Rule;

/**
 * Stores the id of a row in the media table.
 */
class MediaField extends FieldType
{
    public const KEY = 'media';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.media');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->unsignedBigInteger($name)->nullable();
    }

    public function settings(): array
    {
        return [
            'accept' => [
                'label' => __('dynamic-content::fields.settings.accept'),
                'type' => 'select',
                'required' => true,
                'default' => 'images',
                'options' => ['images' => __('dynamic-content::fields.settings.accept_images'), 'any' => __('dynamic-content::fields.settings.accept_any')],
            ],
            'directory' => [
                'label' => __('dynamic-content::fields.settings.directory'),
                'type' => 'text',
                'help' => __('dynamic-content::fields.settings.directory_help'),
                'rules' => ['max:255'],
            ],
        ];
    }

    public function valueRules(CollectionField $field): array
    {
        return [
            'integer',
            Rule::exists((new Media)->getTable(), 'id'),
            function (string $attribute, mixed $value, Closure $fail) use ($field) {
                if ($field->setting('accept') !== 'images') {
                    return;
                }

                $media = Media::query()->find($value);

                if ($media && ! $media->is_image) {
                    $fail(__('dynamic-content::validation.image'));
                }
            },
        ];
    }

    /** Sort by the file path of the media item. */
    public function sortExpression(string $column, CollectionField $field): string
    {
        $media = (new Media)->getTable();

        return "(select lower(path) from {$media} where {$media}.id = {$column})";
    }

    public function matchingValues(string $search, CollectionField $field): array
    {
        return Media::query()
            ->where(fn ($query) => $query->whereLike('path', "%{$search}%")->orWhereLike('alt', "%{$search}%"))
            ->limit(1000)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function toStorage(mixed $value, CollectionField $field): mixed
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function fromStorage(mixed $value, CollectionField $field): mixed
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
