<?php

namespace DynamicContent\Support;

use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

/**
 * Keeps the entries_{id} and entries_{id}_multiple tables in sync with
 * collections and their fields. Other packages cannot use it, see SchemaGuard.
 */
final class SchemaManager
{
    public function __construct(private FieldTypeRegistry $types) {}

    public function createCollectionTables(Collection $collection): void
    {
        SchemaGuard::ensureCallerIsAllowed();

        $entries = $collection->entriesTable();

        Schema::create($entries, function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create($collection->multipleTable(), function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->unsignedBigInteger('entry_id');
            $table->string('handle');
            $table->text('value')->nullable();

            $table->index(['entry_id', 'handle']);
        });
    }

    public function dropCollectionTables(Collection $collection): void
    {
        SchemaGuard::ensureCallerIsAllowed();

        Schema::dropIfExists($collection->multipleTable());
        Schema::dropIfExists($collection->entriesTable());
    }

    public function fieldCreated(CollectionField $field): void
    {
        SchemaGuard::ensureCallerIsAllowed();

        if ($field->isMultiple()) {
            return; // Values live in the _multiple table, no column needed.
        }

        $this->addColumn($field->collection, $field->type, $field->handle);
    }

    public function fieldDeleted(CollectionField $field): void
    {
        SchemaGuard::ensureCallerIsAllowed();

        $collection = $field->collection;

        if ($this->wasMultiple($field, $field->type, (bool) $field->multiple)) {
            DB::table($collection->multipleTable())->where('handle', $field->handle)->delete();

            return;
        }

        if (Schema::hasColumn($collection->entriesTable(), $field->handle)) {
            Schema::table($collection->entriesTable(), fn (Blueprint $table) => $table->dropColumn($field->handle));
        }
    }

    /**
     * Apply a field update: handle rename and type change.
     * Whether a field is multiple is fixed when it is created.
     */
    public function fieldUpdated(CollectionField $field): void
    {
        $collection = $field->collection;

        $oldHandle = $field->getOriginal('handle');
        $oldType = $field->getOriginal('type');
        $wasMultiple = $this->wasMultiple($field, $oldType, (bool) $field->getOriginal('multiple'));
        $newHandle = $field->handle;

        if ($wasMultiple !== $field->isMultiple()) {
            throw new LogicException("The \"multiple\" setting of field [{$oldHandle}] cannot be changed.");
        }

        if ($oldHandle === $newHandle && $oldType === $field->type) {
            return; // Nothing that affects the tables.
        }

        SchemaGuard::ensureCallerIsAllowed();

        if ($wasMultiple) {
            if ($oldHandle !== $newHandle) {
                DB::table($collection->multipleTable())->where('handle', $oldHandle)->update(['handle' => $newHandle]);
            }

            return;
        }

        $entries = $collection->entriesTable();

        if ($oldHandle !== $newHandle) {
            Schema::table($entries, fn (Blueprint $table) => $table->renameColumn($oldHandle, $newHandle));
        }

        if ($oldType !== $field->type) {
            Schema::table($entries, function (Blueprint $table) use ($field) {
                $this->types->get($field->type)->column($table, $field->handle)->change();
            });
        }
    }

    private function addColumn(Collection $collection, string $type, string $column): void
    {
        Schema::table($collection->entriesTable(), function (Blueprint $table) use ($type, $column) {
            $this->types->get($type)->column($table, $column);
        });
    }

    private function wasMultiple(CollectionField $field, string $type, bool $multiple): bool
    {
        if (! $this->types->has($type)) {
            return false;
        }

        $fieldType = $this->types->get($type);

        return $fieldType->alwaysMultiple() || ($multiple && $fieldType->supportsMultiple());
    }
}
