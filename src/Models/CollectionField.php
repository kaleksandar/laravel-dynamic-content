<?php

namespace DynamicContent\Models;

use DynamicContent\FieldTypes\FieldType;
use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Support\SchemaGuard;
use DynamicContent\Support\SchemaManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $collection_id
 * @property string $name
 * @property string $handle
 * @property string|null $instructions
 * @property string $type
 * @property array<string, mixed>|null $settings
 * @property bool $multiple
 * @property array<int, array{label: string, value: string}>|null $options
 * @property string|null $default
 * @property array<int, string>|null $validation
 * @property-read Collection $collection
 */
class CollectionField extends Model
{
    /** Handles that cannot be used because they clash with entry table columns. */
    public const RESERVED_HANDLES = ['id', 'created_at', 'updated_at', 'collection_id', 'entry_id', 'handle', 'value'];

    protected $table = 'collection_fields';

    protected $fillable = [
        'name', 'handle', 'instructions', 'type', 'settings',
        'multiple', 'options', 'default', 'validation',
    ];

    protected function casts(): array
    {
        return [
            'multiple' => 'boolean',
            'settings' => 'array',
            'options' => 'array',
            'validation' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Checked before anything is written, so a refused change leaves no rows behind.
        static::creating(function (CollectionField $field) {
            SchemaGuard::ensureCallerIsAllowed();

            if ($field->fieldType()->alwaysMultiple()) {
                $field->multiple = true;
            }
        });
        static::updating(function (CollectionField $field) {
            if ($field->isDirty(['collection_id', 'handle', 'type', 'multiple'])) {
                SchemaGuard::ensureCallerIsAllowed();
            }
        });
        static::deleting(fn () => SchemaGuard::ensureCallerIsAllowed());

        static::created(fn (CollectionField $field) => app(SchemaManager::class)->fieldCreated($field));
        static::updated(fn (CollectionField $field) => app(SchemaManager::class)->fieldUpdated($field));
        static::deleted(fn (CollectionField $field) => app(SchemaManager::class)->fieldDeleted($field));
    }

    /** @return BelongsTo<Collection, $this> */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function fieldType(): FieldType
    {
        return app(FieldTypeRegistry::class)->get($this->type);
    }

    /** A setting of this field's type, falling back to the type's default. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $this->fieldType()->settingDefault($key) ?? $default;
    }

    public function isMultiple(): bool
    {
        return $this->fieldType()->alwaysMultiple() || ($this->multiple && $this->fieldType()->supportsMultiple());
    }

    /**
     * Validation rules for this field's value(s) when saving an entry.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $custom = array_values(array_filter($this->validation ?? [], fn ($rule) => filled($rule)));

        if (! in_array('required', $custom, true) && ! in_array('nullable', $custom, true)) {
            array_unshift($custom, 'nullable');
        }

        $valueRules = $this->fieldType()->valueRules($this);

        if ($this->isMultiple()) {
            return [
                $this->handle => [...$custom, 'array'],
                $this->handle.'.*' => ['nullable', ...$valueRules],
            ];
        }

        return [$this->handle => [...$custom, ...$valueRules]];
    }

    /**
     * Default value for a new entry (multiple fields: comma separated defaults).
     */
    public function defaultValue(): mixed
    {
        if ($this->isMultiple()) {
            return collect(explode(',', $this->default ?? ''))
                ->map(fn (string $value) => trim($value))
                ->reject(fn (string $value) => $value === '')
                ->map(fn (string $value) => $this->fieldType()->fromStorage($value, $this))
                ->reject(fn (mixed $value) => $value === null)
                ->values()
                ->all();
        }

        return $this->fieldType()->fromStorage($this->default, $this);
    }
}
