# Laravel Dynamic Content

**Users**, **Collections** (with fields and entries) and **Media** sections for the Laravel **Vue starter kit**
dashboard (Inertia 3, Fortify, shadcn-vue, Wayfinder).

## Database layout

| Table                              | Purpose                                                                                                                                                      |
| ---------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `collections`                      | `id`, `name`, `handle`, timestamps                                                                                                                           |
| `collection_fields`                | `id`, `collection_id`, `name`, `handle`, `instructions`, `type`, `settings` (json), `multiple`, `options` (json), `default`, `validation` (json), timestamps |
| `entries_{collection_id}`          | `id`, timestamps, plus **one column per single-value field** (column name = field handle)                                                                    |
| `entries_{collection_id}_multiple` | `id`, `collection_id`, `entry_id`, `handle`, `value`: one row per value of a multiple field                                                                  |
| `media`                            | `id`, `alt`, `directory`, `public` (bool, default true), `path`, timestamps: one row per uploaded file                                                       |

The entry tables are created when a collection is created and dropped when it is deleted.
The `SchemaManager` keeps them in sync with field changes:

- adding a single field adds a column; a multiple field adds nothing (values go in `_multiple`)
- renaming a handle renames the column, or updates `handle` in `_multiple`
- changing the type changes the column type
- **`multiple` is fixed when a field is created**: the dashboard shows it read-only on edit, the
  request ignores changes, and the model layer throws if you try. A multiple field can only switch to
  types that support multiple values.
- deleting a field drops the column, or deletes its rows from `_multiple`

### Other packages cannot change the tables

Only the dashboard and your app's own code (including seeders, commands and Tinker) can change entry tables
through this package. When another Composer package creates or deletes a collection or field, changes a field's
handle or type, or calls `SchemaManager`, a `SchemaChangeDenied` exception is thrown before anything is written.
Field types defined in other packages are refused too, because they define table columns; to use one anyway,
extend it with a class in your app and register that.

This covers the API of this package only. PHP cannot isolate packages from each other, so any installed package
can still use Laravel's `Schema` and `DB` directly or deliberately work around the check. Reading and writing
entries is not restricted.

## Installation

To install from a local folder, add it as a path repository to the app's `composer.json`:

```json
"repositories": [
    { "type": "path", "url": "../laravel-dynamic-content", "options": { "symlink": true } }
]
```

```bash
composer require kaleksandar/laravel-dynamic-content:@dev
php artisan dynamic-content:install   # publishes config + Vue pages/components
```

Add the trait to the user model:

```php
use DynamicContent\Concerns\IsManagedUser;

class User extends Authenticatable
{
    use IsManagedUser;
}
```

```bash
php artisan migrate                   # the oldest user becomes the first admin
php artisan storage:link              # public media files are linked from public/storage
```

The Vue files are copied to `resources/js` of the app, because they use its components and Wayfinder routes.
PHP changes in this package apply immediately; after changing `stubs/js`, publish again with
`php artisan dynamic-content:install --force`. This also overwrites the app's `config/dynamic-content.php`; to
update only the Vue files run `php artisan vendor:publish --tag=dynamic-content-views --force`.

Then add the sidebar group to `resources/js/components/AppSidebar.vue`. It shows a collapsible
"Collections" item with one child link per collection (to its entries), followed by a "Media" link. The
collections come from the shared Inertia prop `dynamicContent.collections`. Links to pages the user may not open
are hidden, based on `dynamicContent.can`:

```vue
import NavCollections from '@/components/dynamic-content/NavCollections.vue';
<!-- ... -->
<NavMain :items="mainNavItems" />
<NavCollections />
```

For the Users section, add `is_admin: boolean` to the `User` type in `resources/js/types/auth.ts` and a link for
admins to `mainNavItems` (as a `computed`):

```ts
import { index as usersIndex } from '@/routes/users';

...(page.props.auth.user.is_admin
    ? [{ title: 'Users', href: usersIndex(), icon: Users }]
    : []),
```

The dashboard lives at `/content/collections` (prefix and middleware are set in `config/dynamic-content.php`).

| Page                                                            | Route                               |
| --------------------------------------------------------------- | ----------------------------------- |
| Collection list (table with **Settings** / **Entries** buttons) | `dynamic-content.collections.index` |
| Settings › Fields tab                                           | `dynamic-content.fields.index`      |
| Settings › General tab (name, handle, delete)                   | `dynamic-content.collections.edit`  |
| Entries list / create / edit                                    | `dynamic-content.entries.*`         |
| Media library                                                   | `dynamic-content.media.index`       |
| Users list / create / edit                                      | `users.*`                           |

## Access

The dashboard is for admins (`users.is_admin`). Access is decided by gates:

| Gate                 | Allows                                                                                |
| -------------------- | ------------------------------------------------------------------------------------- |
| `manage-entries`     | listing, creating, editing and deleting entries of every collection                   |
| `manage-collections` | the collection list, and creating, changing and deleting collections and their fields |
| `manage-media`       | the Media page, and uploading, editing, cropping and deleting files                   |
| `manage-users`       | the Users section                                                                     |

With `manage-entries` but without `manage-media`, users can still see the library in the media picker of an entry
and choose existing files. Files themselves (`dynamic-content.media.file`) open for every signed-in user, so your
app can show private files on its own pages.

To change who has access, define a gate with the same name in your app's service provider:

```php
// Let editors write content, but not change collections, media or users.
Gate::define('manage-entries', fn (User $user) => $user->is_admin || $user->is_editor);
```

## Users

Admins (`users.is_admin`) can list, search, create, edit and delete users at `/users`. New users get no usable
password: **Send Invitation** (shown until the email is verified) emails a signed link, `/invitation/{id}`, where
they set one. The link works once, for 7 days, and setting the password verifies the email.

- Make an existing user an admin: `php artisan users:admin person@example.com`
- Access is decided by the `manage-users` gate. Define a gate with that name in your app to change it
- The password is saved by the app's Fortify `ResetUserPassword` action, so its rules apply
- Admins can't demote or delete themselves in this section. If people can delete their own account elsewhere,
  check `$user->isOnlyAdmin()` there, so there is always an admin left
- Prefix, middleware and how long invitations work are set under `users` in `config/dynamic-content.php`

## Field types

Built in: `string` (with an `input_type` setting: text, email, url, number, tel, password, date, datetime-local, time, color), `text`, `select` (a searchable dropdown of options, single or multiple), `media` (see [Media](#media)), `collections`, `entries` and `users` (see [Links](#links)) and:

| Type         | Stores                | Notes                                                                                                        |
| ------------ | --------------------- | ------------------------------------------------------------------------------------------------------------ |
| `markdown`   | Markdown source       | Toolbar and preview. Render it with `MarkdownField::toHtml($value)`, which removes raw HTML and unsafe links |
| `integer`    | whole number          | Limit it with the `min` / `max` validation rules                                                             |
| `float`      | decimal number        | Same as `integer`                                                                                            |
| `range`      | decimal number        | Slider with `min`, `max` and `step` settings; `min` and `max` are validated, `step` only guides the inputs   |
| `toggle`     | boolean               | Always single. No value counts as off. Use the `accepted` rule (not `required`) to force it on               |
| `radio`      | one option value      | Always single                                                                                                |
| `checkboxes` | list of option values | Always multiple (`FieldType::alwaysMultiple()`), so an existing single field cannot be switched to it        |

If you published `config/dynamic-content.php` before these types existed, add them to `field_types`.

### Adding a field type

1. Create a PHP class that extends `DynamicContent\FieldTypes\FieldType`:

```php
class BooleanField extends FieldType
{
    public function key(): string { return 'boolean'; }
    public function label(): string { return 'Boolean'; }
    public function supportsMultiple(): bool { return false; }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->boolean($name)->nullable();
    }

    public function valueRules(CollectionField $field): array
    {
        return ['boolean'];
    }

    // Optional: settings for this type, stored in collection_fields.settings (json)
    // and shown in the field dialog. Types: select, multiselect, text, number, boolean.
    public function settings(): array
    {
        return [
            'style' => [
                'label' => 'Style',
                'type' => 'select',
                'options' => ['checkbox' => 'Checkbox', 'switch' => 'Switch'],
                'default' => 'checkbox',
                'required' => true,
            ],
        ];
    }
}
```

Read a setting with `$field->setting('style')` (falls back to the declared default) or, in Vue,
`field.settings?.style`. Unknown keys are dropped when the field is saved.

2. Register it in `config/dynamic-content.php` under `field_types`, or from a service provider of your app:
   `app(FieldTypeRegistry::class)->register(BooleanField::class);`
3. Add a Vue input in `resources/js/components/dynamic-content/fields/` and register it in `fields/index.ts`:

```ts
boolean: { component: BooleanInput },
```

Input components receive `field`, `id`, `invalid` and use `v-model`. Set `handlesMultiple: true` if the
component edits the whole array of a multiple field itself; otherwise the form renders one input per value.

## Entries table

- **Search** (`?search=`) matches any field value (contains, case-insensitive); for select fields the
  option labels match too, for links the names of the linked items. `?field=handle` limits the search to one field.
- **Sort** (`?sort=handle&direction=asc|desc`) by `id`, `created_at`, `updated_at` or any field. Default is
  `id` ascending. Text sorts case-insensitively, `string` fields with the `number` input sort numerically,
  and multiple fields sort by their smallest value. Field types can change this by overriding
  `FieldType::sortExpression()`.
- **Columns**: the "Columns" menu chooses which fields are shown. The choice is saved per collection in
  the browser's `localStorage` (`dynamic-content:entries-columns:{collection_id}`). Fields added later are
  shown automatically; "Reset to default" shows the first four fields again.

## Validation

`validation` holds Laravel rules (`required`, `max:255`, …), picked in the UI from a searchable list of every
Laravel string rule (`DynamicContent\Support\ValidationRules`). Rules that take parameters get an input for
them; typing `max:255` in the search box adds the rule with its parameters. They are applied to the
field value; for multiple fields they apply to the array (e.g. `max:3` = at most 3 values) and the type's own
rules (email, url, allowed options, …) are applied to each item. Unknown rules, missing required parameters
and duplicates are rejected when the field is saved.

## Media

The **Media** page (`/content/media`, admins only) lists uploaded files by folder. You can:

- **upload** one or more files (button, or drop files anywhere on the page) into the open folder, as
  public or private
- **create folders**: "New folder" opens an empty folder; it is saved with its first file. Folder names are
  slugged (`Products / Shoes` → `products/shoes`)
- **edit** a file: alt text, folder (moves the file) and visibility (moves it to the other disk); copy its URL
  or download it
- **crop** jpg, png and webp images with a free or fixed ratio, replacing the file or saving a copy. The
  cropping happens in the browser (canvas), so the server needs no GD or Imagick
- **delete** a file: the file is removed and every entry value that used it is cleared
- **search** file names and alt text across all folders

Files are stored under `media/{directory}/` on the public disk (`public = true`, direct URL) or the
private disk (served only to signed-in users by `dynamic-content.media.file`). Disks, the root folder,
the maximum size and blocked extensions (php, html, js, executables, …) are set under `media` in
`config/dynamic-content.php`. File names are slugged and made unique (`photo.png`, `photo-1.png`, …).

### Media field

The `media` field type stores a media id (an integer column, or one row per id in `_multiple` for
multiple fields). In the entry form it opens a picker to browse folders, search and (with the `manage-media`
gate) upload. Settings:

- **Allowed files**: images only (default) or any file
- **Upload folder**: folder the picker opens and uploads to, e.g. `products/photos`

Searching entries matches media file names and alt text; sorting a media column sorts by file path.

```php
use DynamicContent\Models\Media;

$cover = Media::find($entry->cover);            // single media field
$gallery = Media::findMany($entry->value('gallery')); // multiple media field

$cover?->url;   // public URL (or the dashboard file route for private files)
$cover?->alt;
$cover?->is_image;
```

## Links

Three field types link to other records. All can hold one or multiple values:

| Type          | Links to                  | Stores                                |
| ------------- | ------------------------- | ------------------------------------- |
| `collections` | collections               | the collection id, e.g. `3`           |
| `entries`     | entries of any collection | `collection_id:entry_id`, e.g. `3:12` |
| `users`       | users of your app         | the user id, e.g. `7`                 |

The dashboard shows the name of a collection or user, or `#id` when it is empty. An entry is shown by its `name` field, or its `title` field when
the name is missing or empty, or `#id` when both are. Only single-value fields count, and media and link
fields are skipped. Links can be searched and sorted by those labels.

An `entries` field has a **Collections** setting that limits which collections its entries can come from.
With none selected, entries of every collection can be linked. Links outside the selected collections are
rejected when an entry is saved.

Users come from the model in `auth.providers.users.model`, which needs an integer `id` and a `name`. Everyone
who can edit entries can see the names of all users in the picker, but not their emails.

Deleting a collection, an entry or a user (through its model) clears every link to it, and a deleted collection is removed from that
setting.

```php
use App\Models\User;
use DynamicContent\Models\Collection;
use DynamicContent\Support\LinkManager;

$section = Collection::find($entry->section);                    // single collections field
$author = User::find($entry->author);                            // single users field
$post = app(LinkManager::class)->findEntry($entry->post);        // single entries field
$posts = array_map(app(LinkManager::class)->findEntry(...), $entry->value('posts')); // multiple
```

## Building the website

The dashboard is the admin side. For the public side, use the **facade** in your own controllers, and the
**JSON endpoints** for what the browser loads or saves itself.

### The facade

It does not check access: that is up to your controller.

```php
use DynamicContent\Facades\DynamicContent;

DynamicContent::collections();                    // all collections with their fields
DynamicContent::collection('blog_posts');         // by handle or id, 404 when missing

// Entries
$posts = DynamicContent::entries('blog_posts');

$posts->paginate(10);
$posts->search('laravel', sort: 'created_at', direction: 'desc', perPage: 10);
$post = DynamicContent::entry('blog_posts', $id); // 404 when missing

$post->title;                                     // single value
$post->value('tags');                             // multiple value → array
$post->toArray();                                 // everything

$post = $posts->create($posts->validate($request->all()));
$posts->update($post, $posts->validateChanges($post, $request->only('title')));
$posts->delete($post);

// Media
$media = DynamicContent::media();

$media->search(directory: 'products', imagesOnly: true, public: true);
$media->find($post->cover)?->url;

$request->validate(['photo' => ['required', ...$media->fileRules()]]);
$photo = $media->store($request->file('photo'), 'products', alt: 'A red shoe');
$media->update($photo, ['alt' => 'A blue shoe']);
$media->delete($photo);                           // also clears it from entries
```

A page of your site is a normal route, with Inertia or Blade:

```php
Route::get('blog', fn () => Inertia::render('Blog', [
    'posts' => DynamicContent::entries('blog_posts')->search(sort: 'created_at', direction: 'desc'),
]));
```

Values are stored as entered. Escape them, and render Markdown with `MarkdownField::toHtml()`.

### The endpoints

| Method and path (under `/api/content`)     | Route (`dynamic-content.api.*`) | Gate                                   |
| ------------------------------------------ | ------------------------------- | -------------------------------------- |
| `GET collections`                          | `collections.index`             | lists the ones you can read or add to  |
| `GET collections/{collection}`             | `collections.show`              | `api-view-entries` or `api-create-entry` |
| `GET collections/{collection}/entries`     | `entries.index`                 | `api-view-entries`                     |
| `GET collections/{collection}/entries/{id}` | `entries.show`                 | `api-view-entries`                     |
| `POST collections/{collection}/entries`    | `entries.store`                 | `api-create-entry`                     |
| `PATCH collections/{collection}/entries/{id}` | `entries.update`             | `api-update-entry`                     |
| `DELETE collections/{collection}/entries/{id}` | `entries.destroy`           | `api-delete-entry`                     |
| `GET media`, `GET media/{id}`              | `media.index`, `media.show`     | `api-view-media`                       |
| `POST media` (`files[]`)                   | `media.store`                   | `api-upload-media`                     |
| `PATCH media/{id}`                         | `media.update`                  | `api-update-media`                     |
| `DELETE media/{id}`                        | `media.destroy`                 | `api-delete-media`                     |

- `{collection}` is a handle or an id. Updates change only the fields you send
- Entry lists take `search`, `field`, `sort`, `direction`, `page` and `per_page` (at most 100). Media and link
  fields can't be searched or sorted by here, because that could reveal names of users or private content
- Media lists take `directory`, `search`, `images=1`, `page` and `per_page`
- Responses hold `data`, lists also `meta`. Entry responses have `media`: the files the entries use, by id
- Errors are JSON: 403, 404, 422 (validation) and 429 (too many requests)

```ts
import { request } from '@/components/dynamic-content/http'; // sends the CSRF token
import { destroy, index, update } from '@/routes/dynamic-content/api/entries';

const posts = await request(index.url('blog_posts', { query: { sort: 'created_at', direction: 'desc' } }));

await request(update.url({ collection: 'blog_posts', entry: 5 }), {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ title: 'New title' }),
});
await request(destroy.url({ collection: 'blog_posts', entry: 5 }), { method: 'DELETE' });
```

### Who can use the endpoints

At first only people with the `manage-entries` and `manage-media` gates can. To let everyone read a collection,
list its handle in `config/dynamic-content.php`. **All** its entries and fields become public:

```php
'api' => [
    'public_collections' => ['blog_posts'],
],
```

For anything else, define the gate in your app's service provider. This does not give access to the dashboard.
Make the user nullable (`?User`) to include guests:

```php
Gate::define('api-create-entry', fn (?User $user, Collection $collection) => $collection->handle === 'messages');

Gate::define('api-update-entry', fn (User $user, Collection $collection, Entry $entry) =>
    $user->is_admin || ($collection->handle === 'reviews' && $entry->value('author') === $user->id));
```

Your definition replaces the default, so include admins when they need access. Good to know:

- Whoever can create or update an entry can set **every** field, so also `author` or `approved`. When that is a
  problem, keep the gate closed and write a small controller with the facade that sets those fields itself:

```php
$reviews = DynamicContent::entries('reviews');
$reviews->create($reviews->validate([...$request->only('title', 'text'), 'author' => $request->user()->id]));
```

- Private files are left out, unless `api-view-private-media` allows them
- Uploads through the endpoint can't be svg or xml, except with `manage-media`: those files can run scripts
- The endpoints use the session, so they work for pages of the same app. For other clients, change
  `api.middleware`, for example to `['api', 'auth:sanctum']` with Laravel Sanctum installed

Raw queries are available through `$collection->entries()` (an Eloquent builder on `entries_{id}`).

## Languages

All texts are in language files. English is included.

| Part                                                     | File                                               |
| -------------------------------------------------------- | -------------------------------------------------- |
| Backend: messages, validation errors, field types, email | `lang/en/*.php` in this package                    |
| Frontend: the Vue pages and components                   | `components/dynamic-content/lang/en.ts` in the app |

**Backend.** Publish the files to change them in `lang/vendor/dynamic-content/en`:

```bash
php artisan vendor:publish --tag=dynamic-content-lang
```

For another language, translate a copy of the `en` folder, e.g. `lang/vendor/dynamic-content/mk`. Texts that are
missing come from the app's `fallback_locale`, so keep that on `en`. In code: `__('dynamic-content::messages.entry_created')`.

**Frontend.** Copy `lang/en.ts`, translate it and add it to `languages` in `i18n.ts`. TypeScript reports missing
texts. The language is that of `<html lang>`, which the starter kit sets to the app's locale.

```vue
<script setup lang="ts">
import { t, Trans } from '@/components/dynamic-content/i18n';
</script>

<template>
    {{ t('common.editNamed', { name: user.name }) }}
    {{ t('entries.count', { count: 3 }) }}
    <!-- With an element inside the sentence -->
    <Trans message="entries.addFieldsFirst">
        <template #fields><a href="/fields">fields</a></template>
    </Trans>
</template>
```

Publishing the Vue files again with `--force` overwrites changes to `en.ts` and `i18n.ts`. Names and content that
people enter are not translated, and neither are the artisan commands.

## Tests

```bash
composer install
composer test
```
