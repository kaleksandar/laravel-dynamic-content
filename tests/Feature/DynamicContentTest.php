<?php

use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

function makeCollection(string $handle = 'posts'): Collection
{
    test()->post(route('dynamic-content.collections.store'), ['name' => ucfirst($handle), 'handle' => $handle])
        ->assertSessionHasNoErrors();

    return Collection::findByHandle($handle);
}

function addField(Collection $collection, array $data): CollectionField
{
    test()->post(route('dynamic-content.fields.store', $collection), [
        'instructions' => null,
        'multiple' => false,
        'options' => [],
        'default' => null,
        'validation' => [],
        ...$data,
    ])->assertSessionHasNoErrors();

    return $collection->fields()->where('handle', $data['handle'])->firstOrFail();
}

test('guests are redirected', function () {
    auth()->logout();

    $this->get(route('dynamic-content.collections.index'))->assertRedirect(route('login'));
});

test('pages render', function () {
    $collection = makeCollection();
    addField($collection, ['name' => 'Title', 'handle' => 'title', 'type' => 'string', 'settings' => ['input_type' => 'text']]);

    $this->get(route('dynamic-content.collections.index'))
        ->assertInertia(fn ($page) => $page->component('dynamic-content/collections/Index')
            ->has('collections', 1)
            ->where('dynamicContent.collections.0.handle', 'posts'));
    $this->get(route('dynamic-content.fields.index', $collection))
        ->assertInertia(fn ($page) => $page->component('dynamic-content/collections/Fields')->has('fields', 1)->has('fieldTypes', 14));
    $this->get(route('dynamic-content.collections.edit', $collection))
        ->assertInertia(fn ($page) => $page->component('dynamic-content/collections/Settings')->where('entriesCount', 0));
    $this->get(route('dynamic-content.entries.index', $collection))
        ->assertInertia(fn ($page) => $page->component('dynamic-content/entries/Index'));
    $this->get(route('dynamic-content.entries.create', $collection))
        ->assertInertia(fn ($page) => $page->component('dynamic-content/entries/Form')->where('values.title', null));
});

test('creating a collection creates its entry tables and deleting drops them', function () {
    $collection = makeCollection();

    expect(Schema::hasTable("entries_{$collection->id}"))->toBeTrue()
        ->and(Schema::getColumnListing("entries_{$collection->id}"))->toEqualCanonicalizing(['id', 'created_at', 'updated_at'])
        ->and(Schema::getColumnListing("entries_{$collection->id}_multiple"))->toEqualCanonicalizing(['id', 'collection_id', 'entry_id', 'handle', 'value']);

    $this->delete(route('dynamic-content.collections.destroy', $collection))->assertRedirect();

    expect(Schema::hasTable("entries_{$collection->id}"))->toBeFalse()
        ->and(Schema::hasTable("entries_{$collection->id}_multiple"))->toBeFalse();
});

test('single fields add columns, multiple fields do not', function () {
    $collection = makeCollection();
    addField($collection, ['name' => 'Title', 'handle' => 'title', 'type' => 'string', 'settings' => ['input_type' => 'text']]);
    addField($collection, ['name' => 'Body', 'handle' => 'body', 'type' => 'text']);
    addField($collection, ['name' => 'Tags', 'handle' => 'tags', 'type' => 'select', 'multiple' => true,
        'options' => [['label' => 'News', 'value' => 'news'], ['label' => 'Tech', 'value' => 'tech']]]);

    expect(Schema::getColumnListing($collection->entriesTable()))
        ->toContain('title', 'body')
        ->not->toContain('tags');
});

test('field validation rejects bad handles, missing options and invalid rules', function () {
    $collection = makeCollection();

    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'Id', 'handle' => 'id', 'type' => 'text'])
        ->assertSessionHasErrors('handle');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'select', 'options' => []])
        ->assertSessionHasErrors('options');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'string'])
        ->assertSessionHasErrors('settings.input_type');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'string', 'settings' => ['input_type' => 'nope']])
        ->assertSessionHasErrors('settings.input_type');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'text', 'validation' => ['not_a_rule']])
        ->assertSessionHasErrors('validation.0');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'text', 'validation' => ['required', 'max']])
        ->assertSessionHasErrors('validation.1');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'text', 'validation' => ['required:yes']])
        ->assertSessionHasErrors('validation.0');
    $this->post(route('dynamic-content.fields.store', $collection), ['name' => 'X', 'handle' => 'x', 'type' => 'text', 'validation' => ['max:3', 'max:3']])
        ->assertSessionHasErrors('validation.0');
});

test('field types store their own settings', function () {
    $collection = makeCollection();
    $email = addField($collection, ['name' => 'Email', 'handle' => 'email', 'type' => 'string',
        'settings' => ['input_type' => 'email', 'unknown' => 'dropped'], 'validation' => ['required', 'max:100']]);
    $body = addField($collection, ['name' => 'Body', 'handle' => 'body', 'type' => 'text', 'settings' => ['input_type' => 'email']]);

    expect($email->settings)->toBe(['input_type' => 'email'])
        ->and($email->setting('input_type'))->toBe('email')
        ->and($email->validation)->toBe(['required', 'max:100'])
        ->and($body->settings)->toBeNull()
        ->and(Schema::hasColumn('collection_fields', 'input_type'))->toBeFalse();

    $this->get(route('dynamic-content.fields.index', $collection))
        ->assertInertia(fn ($page) => $page
            ->where('fieldTypes.0.settings.0.key', 'input_type')
            ->where('validationRules', fn ($rules) => collect($rules)->contains('name', 'required_if')));
});

test('entries store single and multiple values and validate them', function () {
    $collection = makeCollection();
    addField($collection, ['name' => 'Title', 'handle' => 'title', 'type' => 'string', 'settings' => ['input_type' => 'text'], 'validation' => ['required']]);
    addField($collection, ['name' => 'Email', 'handle' => 'email', 'type' => 'string', 'settings' => ['input_type' => 'email']]);
    addField($collection, ['name' => 'Tags', 'handle' => 'tags', 'type' => 'select', 'multiple' => true,
        'options' => [['label' => 'News', 'value' => 'news'], ['label' => 'Tech', 'value' => 'tech']]]);
    addField($collection, ['name' => 'Links', 'handle' => 'links', 'type' => 'string', 'settings' => ['input_type' => 'url'], 'multiple' => true]);

    $this->post(route('dynamic-content.entries.store', $collection), ['title' => '', 'email' => 'nope', 'tags' => ['other']])
        ->assertSessionHasErrors(['title', 'email', 'tags.0']);

    $this->post(route('dynamic-content.entries.store', $collection), [
        'title' => 'Hello', 'email' => 'a@b.co', 'tags' => ['news', 'tech'], 'links' => ['https://a.test', 'https://b.test'],
    ])->assertSessionHasNoErrors();

    $entry = $collection->entryRepository()->all()->first();

    expect($entry->title)->toBe('Hello')
        ->and($entry->value('tags'))->toBe(['news', 'tech'])
        ->and($entry->value('links'))->toBe(['https://a.test', 'https://b.test'])
        ->and(DB::table($collection->multipleTable())->count())->toBe(4);

    $this->put(route('dynamic-content.entries.update', [$collection, $entry->id]), [
        'title' => 'Updated', 'email' => null, 'tags' => ['tech'], 'links' => [],
    ])->assertSessionHasNoErrors();

    $entry = $collection->entryRepository()->find($entry->id);
    expect($entry->title)->toBe('Updated')
        ->and($entry->value('tags'))->toBe(['tech'])
        ->and($entry->value('links'))->toBe([]);

    $this->delete(route('dynamic-content.entries.destroy', [$collection, $entry->id]))->assertRedirect();

    expect($collection->entries()->count())->toBe(0)
        ->and(DB::table($collection->multipleTable())->count())->toBe(0);
});

test('renaming handles and changing types keeps existing values', function () {
    $collection = makeCollection();
    $field = addField($collection, ['name' => 'Tag', 'handle' => 'tag', 'type' => 'string', 'settings' => ['input_type' => 'text']]);
    $multi = addField($collection, ['name' => 'Links', 'handle' => 'links', 'type' => 'text', 'multiple' => true]);
    $entry = $collection->entryRepository()->create(['tag' => 'alpha', 'links' => ['a', 'b']]);

    $update = fn (CollectionField $field, array $data) => $this->put(route('dynamic-content.fields.update', [$collection, $field]), [
        ...$field->fresh()->only(['name', 'handle', 'type', 'input_type', 'multiple', 'options', 'default', 'validation']),
        ...$data,
    ])->assertSessionHasNoErrors();

    // Rename + change type of a single field.
    $update($field, ['handle' => 'label', 'type' => 'text', 'input_type' => null]);
    expect(Schema::hasColumn($collection->entriesTable(), 'label'))->toBeTrue()
        ->and(Schema::hasColumn($collection->entriesTable(), 'tag'))->toBeFalse()
        ->and($collection->fresh()->entryRepository()->find($entry->id)->label)->toBe('alpha');

    // Rename a multiple field.
    $update($multi, ['handle' => 'urls']);
    expect($collection->fresh()->entryRepository()->find($entry->id)->value('urls'))->toBe(['a', 'b']);

    // Delete field drops the column.
    $this->delete(route('dynamic-content.fields.destroy', [$collection, $field]))->assertRedirect();
    expect(Schema::hasColumn($collection->entriesTable(), 'label'))->toBeFalse();
});

test('multiple cannot be changed after a field is created', function () {
    $collection = makeCollection();
    $single = addField($collection, ['name' => 'Title', 'handle' => 'title', 'type' => 'text']);
    $multi = addField($collection, ['name' => 'Tags', 'handle' => 'tags', 'type' => 'text', 'multiple' => true]);

    foreach ([[$single, true], [$multi, false]] as [$field, $attempt]) {
        $this->put(route('dynamic-content.fields.update', [$collection, $field]), [
            ...$field->only(['name', 'handle', 'type', 'input_type', 'options', 'default', 'validation']),
            'multiple' => $attempt,
        ])->assertSessionHasNoErrors();

        expect($field->fresh()->multiple)->toBe(! $attempt);
    }

    expect(Schema::hasColumn($collection->entriesTable(), 'title'))->toBeTrue()
        ->and(Schema::hasColumn($collection->entriesTable(), 'tags'))->toBeFalse();

    // The model layer refuses it too.
    expect(fn () => $single->fresh()->update(['multiple' => true]))->toThrow(LogicException::class);
});

test('fields are scoped to their collection', function () {
    $a = makeCollection('a_items');
    $b = makeCollection('b_items');
    $field = addField($a, ['name' => 'Title', 'handle' => 'title', 'type' => 'text']);

    $this->delete(route('dynamic-content.fields.destroy', [$b, $field]))->assertNotFound();
});

test('collections are sorted by name, case-insensitive, in the table and the sidebar', function () {
    foreach (['zebra' => 'Zebra', 'apple' => 'apple', 'mango' => 'Mango'] as $handle => $name) {
        $this->post(route('dynamic-content.collections.store'), ['name' => $name, 'handle' => $handle]);
    }

    $this->get(route('dynamic-content.collections.index'))
        ->assertInertia(fn ($page) => $page
            ->where('collections.0.name', 'apple')
            ->where('collections.1.name', 'Mango')
            ->where('collections.2.name', 'Zebra')
            ->where('dynamicContent.collections.0.name', 'apple')
            ->where('dynamicContent.collections.2.name', 'Zebra'));
});

test('fields are listed by id', function () {
    $collection = makeCollection();
    addField($collection, ['name' => 'Zeta', 'handle' => 'zeta', 'type' => 'text']);
    $alpha = addField($collection, ['name' => 'Alpha', 'handle' => 'alpha', 'type' => 'text']);
    $this->put(route('dynamic-content.fields.update', [$collection, $alpha]), [...$alpha->only(['type']), 'name' => 'Alpha', 'handle' => 'a_alpha']);

    $this->get(route('dynamic-content.fields.index', $collection))
        ->assertInertia(fn ($page) => $page->where('fields.0.handle', 'zeta')->where('fields.1.handle', 'a_alpha'));
});

test('entries can be searched and sorted', function () {
    $collection = makeCollection();
    addField($collection, ['name' => 'Title', 'handle' => 'title', 'type' => 'string', 'settings' => ['input_type' => 'text']]);
    addField($collection, ['name' => 'Status', 'handle' => 'status', 'type' => 'select',
        'options' => [['label' => 'Published', 'value' => 'pub'], ['label' => 'Draft', 'value' => 'draft']]]);
    addField($collection, ['name' => 'Tags', 'handle' => 'tags', 'type' => 'text', 'multiple' => true]);

    $repo = $collection->fresh()->entryRepository();
    $b = $repo->create(['title' => 'Banana', 'status' => 'pub', 'tags' => ['yellow', 'fruit']]);
    $a = $repo->create(['title' => 'apple pie', 'status' => 'draft', 'tags' => ['dessert']]);
    $c = $repo->create(['title' => 'Cherry', 'status' => null, 'tags' => []]);

    $ids = fn (array $query) => collect(
        $this->get(route('dynamic-content.entries.index', [$collection, ...$query]))
            ->assertOk()
            ->viewData('page')['props']['entries']['data']
    )->pluck('id')->all();

    // Default: id ascending.
    expect($ids([]))->toBe([$b->id, $a->id, $c->id]);

    // Search: single value (case-insensitive), multiple value, select option label.
    expect($ids(['search' => 'APPLE']))->toBe([$a->id])
        ->and($ids(['search' => 'fruit']))->toBe([$b->id])
        ->and($ids(['search' => 'publish']))->toBe([$b->id])
        ->and($ids(['search' => 'e']))->toBe([$b->id, $a->id, $c->id]);

    // Search limited to one field.
    expect($ids(['search' => 'dessert', 'field' => 'title']))->toBe([])
        ->and($ids(['search' => 'dessert', 'field' => 'tags']))->toBe([$a->id]);

    // Sort by single field and by multiple field (smallest value), both directions.
    expect($ids(['sort' => 'title', 'direction' => 'asc']))->toBe([$a->id, $b->id, $c->id]) // case-insensitive
        ->and($ids(['sort' => 'title', 'direction' => 'desc']))->toBe([$c->id, $b->id, $a->id])
        ->and($ids(['sort' => 'id', 'direction' => 'desc']))->toBe([$c->id, $a->id, $b->id])
        ->and($ids(['sort' => 'tags', 'direction' => 'desc']))->toBe([$b->id, $a->id, $c->id]);

    // Unknown sort keys / fields are rejected.
    $this->get(route('dynamic-content.entries.index', [$collection, 'sort' => 'nope']))->assertSessionHasErrors('sort');
    $this->get(route('dynamic-content.entries.index', [$collection, 'field' => 'nope']))->assertSessionHasErrors('field');
});

test('number fields sort numerically', function () {
    $collection = makeCollection();
    addField($collection, ['name' => 'Price', 'handle' => 'price', 'type' => 'string', 'settings' => ['input_type' => 'number']]);
    $repo = $collection->fresh()->entryRepository();
    $nine = $repo->create(['price' => '9']);
    $ten = $repo->create(['price' => '10']);
    $half = $repo->create(['price' => '0.5']);

    $ids = collect($this->get(route('dynamic-content.entries.index', [$collection, 'sort' => 'price']))
        ->viewData('page')['props']['entries']['data'])->pluck('id')->all();

    expect($ids)->toBe([$half->id, $nine->id, $ten->id]);
});
