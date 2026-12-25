<?php

use DynamicContent\Facades\DynamicContent;
use DynamicContent\Models\Collection;
use DynamicContent\Models\Entry;
use DynamicContent\Models\Media;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');

    $this->posts = Collection::create(['name' => 'Posts', 'handle' => 'posts']);
    $this->posts->fields()->createMany([
        ['name' => 'Title', 'handle' => 'title', 'type' => 'string', 'validation' => ['required', 'max:20']],
        ['name' => 'Status', 'handle' => 'status', 'type' => 'string', 'default' => 'new'],
        ['name' => 'Tags', 'handle' => 'tags', 'type' => 'string', 'multiple' => true],
        ['name' => 'Cover', 'handle' => 'cover', 'type' => 'media', 'settings' => ['accept' => 'any']],
        ['name' => 'Author', 'handle' => 'author', 'type' => 'users'],
    ]);
    $this->hidden = Collection::create(['name' => 'Hidden', 'handle' => 'hidden']);

    config(['dynamic-content.api.public_collections' => ['posts']]);
});

function api(string $name, mixed $parameters = []): string
{
    return route("dynamic-content.api.{$name}", $parameters);
}

function storeText(string $name, bool $public = true): Media
{
    return DynamicContent::media()->store(UploadedFile::fake()->createWithContent($name, 'text'), 'docs', $public);
}

test('the facade manages collections and entries', function () {
    expect(DynamicContent::collections()->pluck('handle')->all())->toBe(['hidden', 'posts'])
        ->and(DynamicContent::collection('posts')->id)->toBe($this->posts->id)
        ->and(DynamicContent::collection($this->posts->id)->handle)->toBe('posts')
        ->and(fn () => DynamicContent::collection('nope'))->toThrow(ModelNotFoundException::class);

    $posts = DynamicContent::entries('posts');
    $post = $posts->create($posts->validate(['title' => 'Hello', 'tags' => ['a', 'b']]));
    $posts->update($post, $posts->validateChanges($post, ['title' => 'Bye']));

    $post = DynamicContent::entry('posts', $post->id);
    expect($post->title)->toBe('Bye')
        ->and($post->value('tags'))->toBe(['a', 'b']);

    $posts->delete($post);
    expect($posts->all())->toHaveCount(0);
});

test('the facade manages media', function () {
    $media = DynamicContent::media();
    $file = storeText('a.txt');
    storeText('b.txt', public: false);

    expect($media->search()->total())->toBe(2)
        ->and($media->search(directory: '')->total())->toBe(0)
        ->and($media->search(directory: 'docs', public: true)->pluck('name')->all())->toBe(['a.txt'])
        ->and($media->search(imagesOnly: true)->total())->toBe(0);

    $media->update($file, ['alt' => 'First']);
    expect($media->find($file->id)->alt)->toBe('First');

    $media->delete($file);
    expect($media->find($file->id))->toBeNull();
});

test('guests can only read public collections', function () {
    $entry = $this->posts->refresh()->entryRepository()->create(['title' => 'Hello', 'tags' => ['a']]);

    $this->getJson(api('collections.index'))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.handle', 'posts')
        ->assertJsonPath('data.0.fields.0', [
            'name' => 'Title', 'handle' => 'title', 'instructions' => null, 'type' => 'string', 'options' => null,
            'multiple' => false, 'required' => true,
        ]);
    $this->getJson(api('collections.show', 'posts'))->assertOk();
    $this->getJson(api('entries.index', 'posts'))->assertOk()
        ->assertJsonPath('data.0.title', 'Hello')
        ->assertJsonPath('data.0.tags', ['a'])
        ->assertJsonPath('meta.total', 1);
    $this->getJson(api('entries.show', ['posts', $entry->id]))->assertOk()->assertJsonPath('data.id', $entry->id);
    $this->getJson(api('entries.show', ['posts', 99]))->assertNotFound();

    $this->getJson(api('collections.show', 'hidden'))->assertForbidden();
    $this->getJson(api('entries.index', 'hidden'))->assertForbidden();
    $this->getJson(api('entries.index', $this->hidden->id))->assertForbidden();
    $this->getJson(api('entries.index', 'nope'))->assertNotFound();
});

test('guests and ordinary users cannot change anything by default', function (bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(User::factory()->create());
    }

    $entry = $this->posts->refresh()->entryRepository()->create(['title' => 'Hello']);
    $media = storeText('a.txt');

    $this->postJson(api('entries.store', 'posts'), ['title' => 'New'])->assertForbidden();
    $this->patchJson(api('entries.update', ['posts', $entry->id]), ['title' => 'New'])->assertForbidden();
    $this->deleteJson(api('entries.destroy', ['posts', $entry->id]))->assertForbidden();
    $this->getJson(api('media.index'))->assertForbidden();
    $this->getJson(api('media.show', $media))->assertForbidden();
    $this->postJson(api('media.store'), ['files' => [UploadedFile::fake()->create('b.txt')]])->assertForbidden();
    $this->patchJson(api('media.update', $media), ['alt' => 'New'])->assertForbidden();
    $this->deleteJson(api('media.destroy', $media))->assertForbidden();

    expect($this->posts->entries()->pluck('title')->all())->toBe(['Hello'])
        ->and(Media::sole()->alt)->toBeNull();
})->with(['guest' => false, 'user' => true]);

test('managers can create, edit and delete entries', function () {
    $this->actingAs(User::factory()->admin()->create());

    // Not a JSON request: errors are still JSON.
    $this->post(api('entries.store', 'posts'), ['title' => ''])->assertUnprocessable()->assertJsonValidationErrors('title');

    $id = $this->postJson(api('entries.store', 'posts'), ['title' => 'Hello', 'tags' => ['a'], 'id' => 50, 'unknown' => 1])
        ->assertCreated()
        ->assertJsonPath('data.status', 'new')
        ->json('data.id');
    expect($id)->toBe(1);

    $this->patchJson(api('entries.update', ['posts', $id]), ['status' => 'done'])->assertOk()
        ->assertJsonPath('data.title', 'Hello')
        ->assertJsonPath('data.status', 'done')
        ->assertJsonPath('data.tags', ['a']);
    $this->patchJson(api('entries.update', ['posts', $id]), ['title' => null])->assertJsonValidationErrors('title');

    $this->deleteJson(api('entries.destroy', ['posts', $id]))->assertNoContent();
    expect($this->posts->entries()->count())->toBe(0);
});

test('managers can list, upload, edit and delete media', function () {
    $this->actingAs(User::factory()->admin()->create());

    $id = $this->postJson(api('media.store'), [
        'files' => [UploadedFile::fake()->createWithContent('a.txt', 'text')], 'directory' => 'My Docs', 'public' => false,
    ])->assertCreated()->assertJsonPath('data.0.path', 'media/my-docs/a.txt')->json('data.0.id');

    $this->getJson(api('media.index'))->assertJsonPath('meta.total', 1);
    $this->getJson(api('media.index', ['directory' => '']))->assertJsonPath('meta.total', 0);
    $this->patchJson(api('media.update', $id), ['alt' => 'Text'])->assertOk()
        ->assertJsonPath('data.alt', 'Text')
        ->assertJsonPath('data.public', false)
        ->assertJsonPath('data.directory', 'my-docs');
    $this->postJson(api('media.store'), ['files' => [UploadedFile::fake()->create('x.php')]])->assertUnprocessable();
    $this->deleteJson(api('media.destroy', $id))->assertNoContent();
    Storage::disk('local')->assertMissing('media/my-docs/a.txt');
});

test('the app can open the endpoints without giving access to the dashboard', function () {
    Gate::define('api-create-entry', fn (?User $user, Collection $collection): bool => $collection->handle === 'posts');
    Gate::define('api-update-entry', fn (User $user, Collection $collection, Entry $entry): bool => $entry->value('author') === $user->id);

    [$ana, $bob] = User::factory()->count(2)->create();

    $this->postJson(api('entries.store', 'posts'), ['title' => 'Guest'])->assertCreated();
    $this->postJson(api('entries.store', 'hidden'))->assertForbidden();
    $id = $this->postJson(api('entries.store', 'posts'), ['title' => 'Ana', 'author' => $ana->id])->json('data.id');

    $this->actingAs($bob)->patchJson(api('entries.update', ['posts', $id]), ['title' => 'Bob'])->assertForbidden();
    $this->actingAs($ana)->patchJson(api('entries.update', ['posts', $id]), ['title' => 'Mine'])->assertOk();
    $this->get(route('dynamic-content.entries.index', $this->posts))->assertForbidden();
});

test('visitors do not see private media', function () {
    Gate::define('api-view-media', fn (?User $user): bool => true);
    $public = storeText('open.txt');
    $private = storeText('secret.txt', public: false);
    $posts = $this->posts->refresh()->entryRepository();
    $posts->create(['title' => 'One', 'cover' => $public->id]);
    $posts->create(['title' => 'Two', 'cover' => $private->id]);

    $this->getJson(api('media.index'))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'open.txt');
    $this->getJson(api('media.show', $private))->assertNotFound();
    expect(array_keys($this->getJson(api('entries.index', 'posts'))->json('media')))->toBe([$public->id]);

    $this->actingAs(User::factory()->admin()->create());
    expect($this->getJson(api('entries.index', 'posts'))->json('media'))->toHaveCount(2);
});

test('visitors cannot search or sort by names of linked users and media', function () {
    $ana = User::factory()->create(['name' => 'Ana Secret']);
    $posts = $this->posts->refresh()->entryRepository();
    $posts->create(['title' => 'Hello', 'author' => $ana->id]);

    expect($posts->search('secret')->total())->toBe(1);
    $this->getJson(api('entries.index', ['posts', 'search' => 'secret']))->assertJsonPath('meta.total', 0);
    $this->getJson(api('entries.index', ['posts', 'search' => 'hello']))->assertJsonPath('meta.total', 1);
    $this->getJson(api('entries.index', ['posts', 'search' => 'x', 'field' => 'author']))->assertJsonValidationErrors('field');
    $this->getJson(api('entries.index', ['posts', 'sort' => 'cover']))->assertJsonValidationErrors('sort');
    $this->getJson(api('entries.index', ['posts', 'per_page' => 1000]))->assertJsonValidationErrors('per_page');
});

test('visitors allowed to upload cannot upload files that run scripts', function () {
    Gate::define('api-upload-media', fn (?User $user): bool => true);
    $svg = fn () => ['files' => [UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')]];

    $this->postJson(api('media.store'), $svg())->assertUnprocessable();
    $this->postJson(api('media.store'), ['files' => [UploadedFile::fake()->createWithContent('x.txt', 'text')]])->assertCreated();

    $this->actingAs(User::factory()->admin()->create())->postJson(api('media.store'), $svg())->assertCreated();
});
