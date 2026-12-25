<?php

use DynamicContent\Models\Collection;
use DynamicContent\Support\LinkManager;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

/** @param array<string, array<string, mixed>|string> $fields handle => type or field data */
function linkCollection(string $name, array $fields = []): Collection
{
    $collection = Collection::create(['name' => $name, 'handle' => strtolower($name)]);

    foreach ($fields as $handle => $field) {
        $collection->fields()->create([
            'name' => ucfirst($handle),
            'handle' => $handle,
            ...(is_string($field) ? ['type' => $field] : $field),
        ]);
    }

    return $collection->load('fields');
}

function linkingCollection(): Collection
{
    return linkCollection('Pages', [
        'section' => 'collections',
        'sections' => ['type' => 'collections', 'multiple' => true],
        'post' => 'entries',
        'posts' => ['type' => 'entries', 'multiple' => true],
    ]);
}

test('link fields can be added from the dashboard', function () {
    $pages = linkCollection('Pages');

    foreach (['collections', 'entries'] as $type) {
        $this->post(route('dynamic-content.fields.store', $pages), [
            'name' => $type, 'handle' => "linked_{$type}", 'type' => $type, 'multiple' => true, 'options' => [], 'validation' => [],
        ])->assertSessionHasNoErrors();
    }

    expect($pages->fields()->pluck('multiple', 'type')->all())->toBe(['collections' => true, 'entries' => true]);
});

test('links are stored as collection id and collection_id:entry_id', function () {
    $posts = linkCollection('Posts', ['title' => 'string']);
    $first = $posts->entryRepository()->create(['title' => 'First']);
    $second = $posts->entryRepository()->create(['title' => 'Second']);
    $pages = linkingCollection();

    $this->post(route('dynamic-content.entries.store', $pages), [
        'section' => (string) $posts->id,
        'sections' => [(string) $pages->id, (string) $posts->id],
        'post' => "{$posts->id}:{$first->id}",
        'posts' => ["{$posts->id}:{$second->id}", "{$posts->id}:{$first->id}"],
    ])->assertSessionHasNoErrors();

    $row = DB::table($pages->entriesTable())->first();
    expect($row->section)->toBe($posts->id)
        ->and($row->post)->toBe("{$posts->id}:{$first->id}")
        ->and(DB::table($pages->multipleTable())->orderBy('id')->pluck('value')->all())->toBe([
            (string) $pages->id, (string) $posts->id, "{$posts->id}:{$second->id}", "{$posts->id}:{$first->id}",
        ]);

    $entry = $pages->entryRepository()->find($row->id);
    expect($entry->section)->toBe($posts->id)
        ->and($entry->value('sections'))->toBe([$pages->id, $posts->id])
        ->and(app(LinkManager::class)->findEntry($entry->post)->title)->toBe('First');
});

test('invalid links are rejected', function (array $values, string $error) {
    linkCollection('Posts', ['title' => 'string']);

    $this->post(route('dynamic-content.entries.store', linkingCollection()), $values)->assertSessionHasErrors($error);
})->with([
    'missing collection' => [['section' => 999], 'section'],
    'missing collection in list' => [['sections' => [999]], 'sections.0'],
    'missing entry' => [['post' => '1:999'], 'post'],
    'entry of missing collection' => [['post' => '999:1'], 'post'],
    'no collection id' => [['post' => '1'], 'post'],
    'malformed' => [['posts' => ['1:1:1']], 'posts.0'],
    'not a string' => [['posts' => [['1:1']]], 'posts.0'],
]);

test('the dashboard shows the name, else the title, else the id', function () {
    $named = linkCollection('Named', ['title' => 'string', 'name' => 'string']);
    $titled = linkCollection('Titled', ['title' => 'string']);
    $plain = linkCollection('Plain', ['name' => ['type' => 'string', 'multiple' => true], 'title' => 'media']);

    $links = [
        "{$named->id}:{$named->entryRepository()->create(['name' => 'A name', 'title' => 'Ignored'])->id}" => 'A name',
        "{$named->id}:{$named->entryRepository()->create(['title' => 'Only title'])->id}" => 'Only title',
        "{$named->id}:{$named->entryRepository()->create([])->id}" => '#3',
        "{$titled->id}:{$titled->entryRepository()->create(['title' => 'A title'])->id}" => 'A title',
        "{$plain->id}:{$plain->entryRepository()->create(['name' => ['x']])->id}" => '#1',
    ];

    $pages = linkingCollection();
    $page = $pages->entryRepository()->create(['section' => $named->id, 'posts' => array_keys($links)]);

    foreach ([
        route('dynamic-content.entries.index', $pages),
        route('dynamic-content.entries.edit', [$pages, $page->id]),
    ] as $url) {
        $this->get($url)->assertInertia(fn ($inertia) => $inertia->where(
            'links',
            fn ($shown) => $shown->map(fn ($link) => $link['label'])->all() == ["collections:{$named->id}" => 'Named']
                + collect($links)->mapWithKeys(fn ($label, $value) => ["entries:{$value}" => $label])->all(),
        ));
    }
});

test('the picker lists and searches collections and entries', function () {
    $posts = linkCollection('Posts', ['title' => 'string']);
    foreach (range(1, 21) as $i) {
        $posts->entryRepository()->create(['title' => "Post {$i}"]);
    }
    $people = linkCollection('People', ['name' => 'string']);
    $people->entryRepository()->create(['name' => 'Ana']);

    $browse = fn (string $type, string $search = '') => $this
        ->getJson(route('dynamic-content.links.index', ['type' => $type, 'search' => $search]))->assertOk();

    expect($browse('collections')->json('links.*.label'))->toBe(['People', 'Posts'])
        ->and($browse('collections', 'peo')->json('links.*.value'))->toBe([(string) $people->id])
        ->and($browse('entries')->json('links.0'))->toBe(['type' => 'entries', 'value' => "{$people->id}:1", 'label' => 'Ana', 'collection' => 'People'])
        ->and($browse('entries')->json('links'))->toHaveCount(21)
        ->and($browse('entries')->json('more'))->toBeTrue()
        ->and($browse('entries', 'ana')->json())->toMatchArray(['more' => false])
        ->and($browse('entries', 'ana')->json('links.*.value'))->toBe(["{$people->id}:1"])
        ->and($browse('entries', '#21')->json('links.*.label'))->toBe(['Post 21']);

    $this->getJson(route('dynamic-content.links.index', ['type' => 'media']))->assertUnprocessable();
    auth()->logout();
    $this->getJson(route('dynamic-content.links.index', ['type' => 'entries']))->assertUnauthorized();
});

test('entries can be searched and sorted by the labels of their links', function () {
    $posts = linkCollection('Posts', ['title' => 'string']);
    $people = linkCollection('Articles', ['name' => 'string']);
    $zebra = "{$posts->id}:{$posts->entryRepository()->create(['title' => 'Zebra'])->id}";
    $apple = "{$people->id}:{$people->entryRepository()->create(['name' => 'apple'])->id}";

    $pages = linkingCollection();
    $repository = $pages->entryRepository();
    $one = $repository->create(['section' => $posts->id, 'sections' => [$posts->id], 'post' => $zebra, 'posts' => [$zebra]])->id;
    $two = $repository->create(['section' => $people->id, 'sections' => [$people->id], 'post' => $apple, 'posts' => [$apple]])->id;

    foreach (['section', 'sections', 'post', 'posts'] as $handle) {
        expect($repository->search(sort: $handle)->pluck('id')->all())->toBe([$two, $one])
            ->and($repository->search(sort: $handle, direction: 'desc')->pluck('id')->all())->toBe([$one, $two]);
    }

    foreach (['section' => 'artic', 'sections' => 'artic', 'post' => 'appl', 'posts' => 'appl'] as $handle => $search) {
        expect($repository->search($search, $handle)->pluck('id')->all())->toBe([$two]);
    }
});

test('deleting an entry or a collection clears links to it only', function () {
    $posts = linkCollection('Posts', ['title' => 'string']);
    [$gone, $kept] = [$posts->entryRepository()->create(['title' => 'Gone']), $posts->entryRepository()->create(['title' => 'Kept'])];
    $pages = linkingCollection();
    $repository = $pages->entryRepository();
    $page = $repository->create([
        'section' => $posts->id,
        'sections' => [$posts->id, $pages->id],
        'post' => "{$posts->id}:{$gone->id}",
        'posts' => ["{$posts->id}:{$gone->id}", "{$posts->id}:{$kept->id}"],
    ]);
    $self = "{$pages->id}:{$page->id}";

    $this->delete(route('dynamic-content.entries.destroy', [$posts, $gone->id]))->assertSessionHasNoErrors();

    $page = $repository->find($page->id);
    expect($page->post)->toBeNull()
        ->and($page->value('posts'))->toBe(["{$posts->id}:{$kept->id}"])
        ->and($page->section)->toBe($posts->id);

    $repository->update($page, ['post' => "{$posts->id}:{$kept->id}", 'posts' => ["{$posts->id}:{$kept->id}", $self]]);
    $this->delete(route('dynamic-content.collections.destroy', $posts))->assertSessionHasNoErrors();

    $page = $repository->find($page->id);
    expect($page->section)->toBeNull()
        ->and($page->value('sections'))->toBe([$pages->id])
        ->and($page->post)->toBeNull()
        ->and($page->value('posts'))->toBe([$self]);

    // A collection that links to itself can be deleted too.
    $this->delete(route('dynamic-content.collections.destroy', $pages))->assertSessionHasNoErrors();
    expect(Collection::query()->count())->toBe(0);
});

test('an entries field can be limited to some collections', function () {
    $posts = linkCollection('Posts', ['title' => 'string']);
    $people = linkCollection('People', ['name' => 'string']);
    $post = "{$posts->id}:{$posts->entryRepository()->create(['title' => 'Post'])->id}";
    $person = "{$people->id}:{$people->entryRepository()->create(['name' => 'Ana'])->id}";
    $pages = linkCollection('Pages');
    $addField = fn (string $handle, mixed $collections) => $this->post(route('dynamic-content.fields.store', $pages), [
        'name' => $handle, 'handle' => $handle, 'type' => 'entries', 'multiple' => false, 'options' => [], 'validation' => [],
        'settings' => ['collections' => $collections],
    ]);

    $this->get(route('dynamic-content.fields.index', $pages))->assertInertia(fn ($page) => $page->where(
        'fieldTypes',
        fn ($types) => $types->firstWhere('key', 'entries')['settings'][0]['options'] === [
            ['value' => (string) $pages->id, 'label' => 'Pages'],
            ['value' => (string) $people->id, 'label' => 'People'],
            ['value' => (string) $posts->id, 'label' => 'Posts'],
        ],
    ));

    $addField('bad', ['999'])->assertSessionHasErrors('settings.collections.0');
    $addField('bad', 'x')->assertSessionHasErrors('settings.collections');
    $addField('limited', [(string) $posts->id])->assertSessionHasNoErrors();
    $addField('any', [])->assertSessionHasNoErrors();

    $field = $pages->fields()->firstWhere('handle', 'limited');
    expect($field->settings)->toBe(['collections' => [(string) $posts->id]]);

    $store = fn (array $values) => $this->post(route('dynamic-content.entries.store', $pages), $values);
    $store(['limited' => $person])->assertSessionHasErrors('limited');
    $store(['limited' => $post, 'any' => $person])->assertSessionHasNoErrors();

    $this->getJson(route('dynamic-content.links.index', ['type' => 'entries', 'collections' => [$posts->id]]))
        ->assertOk()->assertJsonPath('links.*.value', [$post]);

    // Deleting an allowed collection removes it from the setting.
    $field->update(['settings' => ['collections' => [(string) $posts->id, (string) $people->id]]]);
    $people->delete();
    expect($field->refresh()->settings)->toBe(['collections' => [(string) $posts->id]]);
});

test('users are linked by id and shown by name, else id', function () {
    [$ana, $bob, $unnamed] = [
        User::factory()->create(['name' => 'Ana']),
        User::factory()->create(['name' => 'bob']),
        User::factory()->create(['name' => '']),
    ];
    $pages = linkCollection('Pages', [
        'section' => 'collections',
        'author' => 'users',
        'editors' => ['type' => 'users', 'multiple' => true],
    ]);
    // A collection with the same id as a user must not be mixed up with it.
    while (Collection::query()->max('id') < $ana->id) {
        $same = linkCollection('Same'.Collection::query()->count());
    }

    $this->post(route('dynamic-content.entries.store', $pages), [
        'section' => $ana->id, 'author' => (string) $ana->id, 'editors' => [$bob->id, $unnamed->id],
    ])->assertSessionHasNoErrors();

    $entry = $pages->entryRepository()->search()->first();
    expect(DB::table($pages->entriesTable())->value('author'))->toBe($ana->id)
        ->and($entry->value('editors'))->toBe([$bob->id, $unnamed->id]);

    foreach ([
        route('dynamic-content.entries.index', $pages),
        route('dynamic-content.entries.edit', [$pages, $entry->id]),
    ] as $url) {
        $this->get($url)->assertInertia(fn ($page) => $page->where(
            'links',
            fn ($links) => $links->map(fn ($link) => $link['label'])->all() == [
                "collections:{$ana->id}" => $same->name,
                "users:{$ana->id}" => 'Ana',
                "users:{$bob->id}" => 'bob',
                "users:{$unnamed->id}" => "#{$unnamed->id}",
            ],
        ));
    }

    $this->post(route('dynamic-content.entries.store', $pages), ['author' => 999, 'editors' => [$ana->id, 999]])
        ->assertSessionHasErrors(['author', 'editors.1']);
});

test('users can be picked, searched and sorted without exposing their email', function () {
    $ana = User::factory()->create(['name' => 'Ana Zed', 'email' => 'hidden@example.com']);
    $bob = User::factory()->create(['name' => 'bob Zed']);
    $browse = fn (string $search) => $this
        ->getJson(route('dynamic-content.links.index', ['type' => 'users', 'search' => $search]))->assertOk()->json('links');

    expect($browse('zed'))->toBe([
        ['type' => 'users', 'value' => (string) $ana->id, 'label' => 'Ana Zed', 'collection' => null],
        ['type' => 'users', 'value' => (string) $bob->id, 'label' => 'bob Zed', 'collection' => null],
    ])
        ->and(array_column($browse("#{$bob->id}"), 'label'))->toBe(['bob Zed'])
        ->and($browse('hidden@'))->toBe([]);

    $repository = linkCollection('Pages', ['author' => 'users', 'editors' => ['type' => 'users', 'multiple' => true]])->entryRepository();
    $second = $repository->create(['author' => $bob->id, 'editors' => [$bob->id]])->id;
    $first = $repository->create(['author' => $ana->id, 'editors' => [$ana->id]])->id;

    foreach (['author', 'editors'] as $handle) {
        expect($repository->search(sort: $handle)->pluck('id')->all())->toBe([$first, $second])
            ->and($repository->search('bob', $handle)->pluck('id')->all())->toBe([$second]);
    }
});

test('deleting a user clears links to them only', function () {
    [$gone, $kept] = User::factory()->count(2)->create();
    $repository = linkCollection('Pages', [
        'number' => 'integer', 'author' => 'users', 'editors' => ['type' => 'users', 'multiple' => true],
    ])->entryRepository();
    $id = $repository->create(['number' => $gone->id, 'author' => $gone->id, 'editors' => [$gone->id, $kept->id]])->id;

    $gone->delete();

    $entry = $repository->find($id);
    expect($entry->author)->toBeNull()
        ->and($entry->number)->toBe($gone->id)
        ->and($entry->value('editors'))->toBe([$kept->id]);
});
