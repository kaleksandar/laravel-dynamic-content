<?php

use DynamicContent\Models\Collection;
use DynamicContent\Models\Media;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');

    $this->collection = Collection::create(['name' => 'Posts', 'handle' => 'posts']);
    $this->field = $this->collection->fields()->create(['name' => 'Title', 'handle' => 'title', 'type' => 'string']);
    $this->collection->refresh();

    Storage::disk('local')->put('media/doc.txt', 'text');
    $this->media = Media::query()->forceCreate(['path' => 'media/doc.txt', 'directory' => '', 'public' => false]);

    $this->actingAs(User::factory()->create());
});

test('only admins can manage collections and fields', function () {
    $input = ['name' => 'Changed', 'handle' => 'changed', 'type' => 'string'];

    $this->get(route('dynamic-content.collections.index'))->assertForbidden();
    $this->post(route('dynamic-content.collections.store'), $input)->assertForbidden();
    $this->get(route('dynamic-content.collections.edit', $this->collection))->assertForbidden();
    $this->put(route('dynamic-content.collections.update', $this->collection), $input)->assertForbidden();
    $this->delete(route('dynamic-content.collections.destroy', $this->collection))->assertForbidden();

    $this->get(route('dynamic-content.fields.index', $this->collection))->assertForbidden();
    $this->post(route('dynamic-content.fields.store', $this->collection), $input)->assertForbidden();
    $this->put(route('dynamic-content.fields.update', [$this->collection, $this->field]), $input)->assertForbidden();
    $this->delete(route('dynamic-content.fields.destroy', [$this->collection, $this->field]))->assertForbidden();

    expect(Collection::pluck('handle')->all())->toBe(['posts'])
        ->and($this->collection->fields()->pluck('handle')->all())->toBe(['title']);
});

test('only admins can manage media', function () {
    $this->get(route('dynamic-content.media.index'))->assertForbidden();
    $this->post(route('dynamic-content.media.store'), ['files' => [UploadedFile::fake()->create('new.txt')]])->assertForbidden();
    $this->put(route('dynamic-content.media.update', $this->media), ['public' => true])->assertForbidden();
    $this->post(route('dynamic-content.media.crop', $this->media))->assertForbidden();
    $this->delete(route('dynamic-content.media.destroy', $this->media))->assertForbidden();

    expect(Media::count())->toBe(1)
        ->and($this->media->fresh()->public)->toBeFalse();
});

test('only admins can manage entries', function () {
    $entry = $this->collection->entryRepository()->create(['title' => 'Hello']);
    $route = [$this->collection, $entry->id];

    $this->get(route('dynamic-content.entries.index', $this->collection))->assertForbidden();
    $this->get(route('dynamic-content.entries.create', $this->collection))->assertForbidden();
    $this->post(route('dynamic-content.entries.store', $this->collection), ['title' => 'New'])->assertForbidden();
    $this->get(route('dynamic-content.entries.edit', $route))->assertForbidden();
    $this->put(route('dynamic-content.entries.update', $route), ['title' => 'Changed'])->assertForbidden();
    $this->delete(route('dynamic-content.entries.destroy', $route))->assertForbidden();

    // Used by the inputs of entry forms.
    $this->postJson(route('dynamic-content.markdown.preview'), ['value' => 'Hi'])->assertForbidden();
    $this->getJson(route('dynamic-content.links.index', ['type' => 'users']))->assertForbidden();
    $this->getJson(route('dynamic-content.media.browse'))->assertForbidden();
    $this->getJson(route('dynamic-content.media.lookup', ['ids' => [$this->media->id]]))->assertForbidden();

    expect($this->collection->entries()->pluck('title')->all())->toBe(['Hello']);
});

test('every signed-in user can open files, but guests cannot', function () {
    $this->get(route('dynamic-content.media.file', $this->media))->assertOk();

    auth()->logout();
    $this->get(route('dynamic-content.media.file', $this->media))->assertRedirect(route('login'));
});

test('the sidebar lists collections only for users who can manage entries', function () {
    Gate::define('manage-collections', fn (User $user): bool => true);

    $this->get(route('dynamic-content.collections.index'))
        ->assertInertia(fn ($page) => $page
            ->where('dynamicContent.collections', [])
            ->where('dynamicContent.can', ['collections' => true, 'entries' => false, 'media' => false]));
});

test('users allowed to manage entries only can edit them and pick existing media', function () {
    Gate::define('manage-entries', fn (User $user): bool => true);

    $this->get(route('dynamic-content.entries.index', $this->collection))
        ->assertInertia(fn ($page) => $page
            ->where('dynamicContent.collections.0.handle', 'posts')
            ->where('dynamicContent.can', ['collections' => false, 'entries' => true, 'media' => false]));
    $this->get(route('dynamic-content.entries.create', $this->collection))->assertOk();
    $this->post(route('dynamic-content.entries.store', $this->collection), ['title' => 'Hello'])->assertSessionHasNoErrors();

    $entry = $this->collection->entries()->sole();
    expect($entry->title)->toBe('Hello');
    $this->put(route('dynamic-content.entries.update', [$this->collection, $entry->id]), ['title' => 'Bye'])->assertSessionHasNoErrors();
    $this->delete(route('dynamic-content.entries.destroy', [$this->collection, $entry->id]))->assertRedirect();

    $this->getJson(route('dynamic-content.media.browse'))->assertOk()->assertJsonCount(1, 'media.data');
    $this->getJson(route('dynamic-content.media.lookup', ['ids' => [$this->media->id]]))->assertOk();

    $this->get(route('dynamic-content.collections.index'))->assertForbidden();
    $this->get(route('dynamic-content.media.index'))->assertForbidden();
});

test('admins are told what they can manage', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dynamic-content.collections.index'))
        ->assertInertia(fn ($page) => $page->where('dynamicContent.can', ['collections' => true, 'entries' => true, 'media' => true]));
});

test('the app can decide who manages collections and media', function () {
    Gate::define('manage-collections', fn (User $user): bool => $user->name === 'Ana');
    Gate::define('manage-media', fn (User $user): bool => $user->name === 'Bob');

    $this->actingAs(User::factory()->create(['name' => 'Ana']));
    $this->get(route('dynamic-content.collections.index'))->assertOk();
    $this->get(route('dynamic-content.media.index'))->assertForbidden();

    $this->actingAs(User::factory()->create(['name' => 'Bob']));
    $this->get(route('dynamic-content.collections.index'))->assertForbidden();
    $this->get(route('dynamic-content.media.index'))->assertOk();
});
