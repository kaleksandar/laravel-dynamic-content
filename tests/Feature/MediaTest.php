<?php

use DynamicContent\Models\Collection;
use DynamicContent\Models\Media;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    Storage::fake('public');
    Storage::fake('local');
});

/** A real 1x1 PNG (the test environment has no GD for fake images). */
function png(string $name = 'photo.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
    );
}

function upload(array $files, string $directory = '', bool $public = true): void
{
    test()->post(route('dynamic-content.media.store'), [
        'files' => $files,
        'directory' => $directory,
        'public' => $public,
    ])->assertSessionHasNoErrors();
}

function mediaCollection(array $field): Collection
{
    test()->post(route('dynamic-content.collections.store'), ['name' => 'Posts', 'handle' => 'posts'])
        ->assertSessionHasNoErrors();
    $collection = Collection::findByHandle('posts');

    test()->post(route('dynamic-content.fields.store', $collection), [
        'type' => 'media',
        'settings' => ['accept' => 'images'],
        'multiple' => false,
        'options' => [],
        'validation' => [],
        ...$field,
    ])->assertSessionHasNoErrors();

    return $collection->refresh();
}

test('uploads go to the public or private disk in their folder with unique names', function () {
    upload([png('My Photo.png'), png('My Photo.png')], 'Products / Shoes');
    upload([png('secret.png')], 'docs', public: false);

    expect(Media::query()->orderBy('id')->pluck('path')->all())->toBe([
        'media/products/shoes/my-photo.png',
        'media/products/shoes/my-photo-1.png',
        'media/docs/secret.png',
    ]);

    $secret = Media::query()->where('path', 'media/docs/secret.png')->first();

    expect(Media::query()->first()->directory)->toBe('products/shoes')
        ->and($secret->public)->toBeFalse()
        ->and($secret->url)->toStartWith(route('dynamic-content.media.file', $secret));

    Storage::disk('public')->assertExists(['media/products/shoes/my-photo.png', 'media/products/shoes/my-photo-1.png']);
    Storage::disk('local')->assertExists('media/docs/secret.png');
    Storage::disk('public')->assertMissing('media/docs/secret.png');
});

test('script files are rejected', function () {
    $this->post(route('dynamic-content.media.store'), [
        'files' => [UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')],
    ])->assertSessionHasErrors('files.0');

    expect(Media::query()->count())->toBe(0);
});

test('the media page lists the folders and files of a folder and searches all folders', function () {
    upload([png('root.png')]);
    upload([png('a.png')], 'products');
    upload([png('b.png')], 'products/shoes');

    $this->get(route('dynamic-content.media.index'))
        ->assertInertia(fn ($page) => $page->component('dynamic-content/media/Index')
            ->has('media.data', 1)
            ->where('media.data.0.name', 'root.png')
            ->where('folders', [['name' => 'products', 'path' => 'products', 'count' => 2]])
            ->where('directories', ['products', 'products/shoes']));

    $this->get(route('dynamic-content.media.index', ['directory' => 'products']))
        ->assertInertia(fn ($page) => $page
            ->has('media.data', 1)
            ->where('folders.0.path', 'products/shoes'));

    $this->get(route('dynamic-content.media.index', ['search' => 'b.png']))
        ->assertInertia(fn ($page) => $page->has('media.data', 1)->where('folders', []));

    $this->getJson(route('dynamic-content.media.browse', ['directory' => 'products']))
        ->assertOk()
        ->assertJsonPath('media.data.0.name', 'a.png');
});

test('editing media updates the alt text and moves the file between folders and disks', function () {
    upload([png()], 'old');
    $media = Media::query()->first();

    $this->put(route('dynamic-content.media.update', $media), ['alt' => 'A photo', 'directory' => 'New/Place', 'public' => false])
        ->assertSessionHasNoErrors();

    $media->refresh();

    expect($media->alt)->toBe('A photo')
        ->and($media->directory)->toBe('new/place')
        ->and($media->path)->toBe('media/new/place/photo.png')
        ->and($media->public)->toBeFalse();

    Storage::disk('public')->assertMissing('media/old/photo.png');
    Storage::disk('local')->assertExists('media/new/place/photo.png');

    $this->get(route('dynamic-content.media.file', $media))->assertOk();
});

test('cropping replaces the image or saves a copy', function () {
    upload([png()]);
    $media = Media::query()->first();

    $this->post(route('dynamic-content.media.crop', $media), ['file' => png('cropped.png')])
        ->assertSessionHasNoErrors();
    expect(Media::query()->count())->toBe(1);

    $this->post(route('dynamic-content.media.crop', $media), ['file' => png('cropped.png'), 'copy' => true])
        ->assertSessionHasNoErrors();

    expect(Media::query()->pluck('path')->all())->toContain('media/photo-cropped.png');
    Storage::disk('public')->assertExists('media/photo-cropped.png');
});

test('media fields store the media id and are validated', function () {
    upload([png()]);
    upload([UploadedFile::fake()->createWithContent('notes.txt', 'hello')]);
    $image = Media::query()->where('path', 'like', '%.png')->first();
    $text = Media::query()->where('path', 'like', '%.txt')->first();

    $collection = mediaCollection(['name' => 'Cover', 'handle' => 'cover']);

    expect(Schema::getColumnType($collection->entriesTable(), 'cover'))->toContain('int');

    $this->post(route('dynamic-content.entries.store', $collection), ['cover' => 9999])
        ->assertSessionHasErrors('cover');
    $this->post(route('dynamic-content.entries.store', $collection), ['cover' => $text->id])
        ->assertSessionHasErrors('cover');
    $this->post(route('dynamic-content.entries.store', $collection), ['cover' => $image->id])
        ->assertSessionHasNoErrors();

    $entry = $collection->entryRepository()->all()->first();
    expect($entry->cover)->toBe($image->id);

    $this->get(route('dynamic-content.entries.index', $collection))
        ->assertInertia(fn ($page) => $page->where("media.{$image->id}.name", 'photo.png'));
    $this->get(route('dynamic-content.entries.index', [$collection, 'search' => 'photo']))
        ->assertInertia(fn ($page) => $page->has('entries.data', 1));
    $this->get(route('dynamic-content.entries.edit', [$collection, $entry->id]))
        ->assertInertia(fn ($page) => $page->where('values.cover', $image->id)->has("media.{$image->id}"));
});

test('deleting media removes the file and clears it from entries', function () {
    upload([png('one.png'), png('two.png')]);
    [$one, $two] = Media::query()->orderBy('id')->get()->all();

    $collection = mediaCollection(['name' => 'Cover', 'handle' => 'cover']);
    $this->post(route('dynamic-content.fields.store', $collection), [
        'name' => 'Gallery', 'handle' => 'gallery', 'type' => 'media', 'multiple' => true,
        'settings' => ['accept' => 'images'], 'options' => [], 'validation' => [],
    ])->assertSessionHasNoErrors();
    $collection->refresh();

    $this->post(route('dynamic-content.entries.store', $collection), [
        'cover' => $one->id, 'gallery' => [$one->id, $two->id],
    ])->assertSessionHasNoErrors();

    $this->delete(route('dynamic-content.media.destroy', $one))->assertSessionHasNoErrors();

    $entry = $collection->entryRepository()->all()->first();

    expect(Media::query()->find($one->id))->toBeNull()
        ->and($entry->cover)->toBeNull()
        ->and($entry->value('gallery'))->toBe([$two->id])
        ->and(DB::table($collection->multipleTable())->count())->toBe(1);

    Storage::disk('public')->assertMissing('media/one.png');
    Storage::disk('public')->assertExists('media/two.png');
});

test('lookup returns media by id', function () {
    upload([png()]);
    $media = Media::query()->first();

    $this->getJson(route('dynamic-content.media.lookup', ['ids' => [$media->id]]))
        ->assertOk()
        ->assertJsonPath("{$media->id}.path", 'media/photo.png');
});
