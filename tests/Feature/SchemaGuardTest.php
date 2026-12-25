<?php

use DynamicContent\Exceptions\SchemaChangeDenied;
use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\FieldTypes\StringField;
use DynamicContent\Models\Collection;
use DynamicContent\Support\SchemaManager;
use Illuminate\Support\Facades\Schema;
use Ramsey\Collection\Collection as RamseyCollection;

/** Has code in another installed package (ramsey/collection) make the call. */
function callFromPackage(callable $callback, mixed $argument): void
{
    (new RamseyCollection('mixed', [$argument]))->map($callback);
}

beforeEach(function () {
    $this->collection = Collection::create(['name' => 'Posts', 'handle' => 'posts']);
    $this->field = $this->collection->fields()->create(['name' => 'Title', 'handle' => 'title', 'type' => 'string']);
});

test('app code can change the tables', function () {
    $table = $this->collection->entriesTable();
    expect(Schema::hasColumn($table, 'title'))->toBeTrue();

    $this->field->update(['handle' => 'label']);
    expect(Schema::hasColumn($table, 'label'))->toBeTrue();

    $this->field->delete();
    expect(Schema::hasColumn($table, 'label'))->toBeFalse();

    $this->collection->delete();
    expect(Schema::hasTable($table))->toBeFalse();
});

test('other packages cannot create collections or fields', function () {
    expect(fn () => callFromPackage([Collection::class, 'create'], ['name' => 'Evil', 'handle' => 'evil']))
        ->toThrow(SchemaChangeDenied::class, 'ramsey/collection')
        ->and(fn () => callFromPackage([$this->collection->fields(), 'create'], ['name' => 'Evil', 'handle' => 'evil', 'type' => 'string']))
        ->toThrow(SchemaChangeDenied::class);

    expect(Collection::count())->toBe(1)
        ->and($this->collection->fields()->count())->toBe(1)
        ->and(Schema::hasColumn($this->collection->entriesTable(), 'evil'))->toBeFalse();
});

test('other packages cannot change or delete collections or fields', function () {
    expect(fn () => callFromPackage([$this->field, 'update'], ['handle' => 'evil']))->toThrow(SchemaChangeDenied::class)
        ->and(fn () => callFromPackage([$this->field->fresh(), 'update'], ['type' => 'integer']))->toThrow(SchemaChangeDenied::class)
        ->and(fn () => callFromPackage([Collection::class, 'destroy'], $this->collection->id))->toThrow(SchemaChangeDenied::class)
        ->and(fn () => callFromPackage([$this->field::class, 'destroy'], $this->field->id))->toThrow(SchemaChangeDenied::class);

    expect(Collection::count())->toBe(1)
        ->and($this->field->fresh()->handle)->toBe('title')
        ->and(Schema::hasColumn($this->collection->entriesTable(), 'title'))->toBeTrue();
});

test('other packages can still make changes that do not affect the tables', function () {
    callFromPackage([$this->field, 'update'], ['name' => 'Headline']);

    expect($this->field->fresh()->name)->toBe('Headline');
});

test('other packages cannot call the schema manager', function (string $method, string $subject) {
    expect(fn () => callFromPackage([app(SchemaManager::class), $method], $this->{$subject}))
        ->toThrow(SchemaChangeDenied::class);

    expect(Schema::hasColumn($this->collection->entriesTable(), 'title'))->toBeTrue();
})->with([
    ['createCollectionTables', 'collection'],
    ['dropCollectionTables', 'collection'],
    ['fieldCreated', 'field'],
    ['fieldDeleted', 'field'],
]);

test('other packages cannot rename a column through the schema manager', function () {
    $this->field->handle = 'evil';

    expect(fn () => callFromPackage([app(SchemaManager::class), 'fieldUpdated'], $this->field))
        ->toThrow(SchemaChangeDenied::class);

    expect(Schema::hasColumn($this->collection->entriesTable(), 'title'))->toBeTrue();
});

test('field types from other packages are refused', function () {
    // The class of a mock is defined by the mockery/mockery package.
    $type = Mockery::mock(StringField::class);

    expect(fn () => app(FieldTypeRegistry::class)->register($type))
        ->toThrow(SchemaChangeDenied::class, 'mockery/mockery');
});

test('field types defined by the app are accepted', function () {
    $type = new class extends StringField
    {
        public function key(): string
        {
            return 'custom';
        }
    };

    expect(app(FieldTypeRegistry::class)->register($type)->has('custom'))->toBeTrue();
});
