# Laravel Dynamic Content

**Users**, **Collections** (with fields and entries) and **Media** sections for the Laravel **Vue and React starter kit**
dashboard (Inertia 3, Fortify, shadcn-vue or shadcn/ui, Wayfinder).

## Database                                                       |

The entry tables are created when a collection is created and dropped when it is deleted.
The `SchemaManager` keeps them in sync with field changes:

- adding a single field adds a column; a multiple field adds nothing (values go in `_multiple`)
- renaming a handle renames the column, or updates `handle` in `_multiple`
- changing the type changes the column type
- after creating a field `multiple` attribute can not be changed
- deleting a field drops the column, or deletes its rows from `_multiple`

## Installation

```bash
composer require kaleksandar/laravel-dynamic-content
php artisan dynamic-content:install   # publishes config + Vue/React pages/components
```

The installer detects Vue or React from the app's `package.json`. If the app uses both, choose one with
`--kit=vue` or `--kit=react`.

Add the trait to the user model:

```php
use DynamicContent\Concerns\IsManagedUser;

class User extends Authenticatable
{
    use IsManagedUser;
}
```

```bash
php artisan migrate
php artisan storage:link
```

### Sidebar

Add the sidebar group to the sidebar of the starter kit. It shows a collapsible
"Collections" item with one child link per collection (to its entries), followed by a "Media" link. The
collections come from the shared Inertia prop `dynamicContent.collections`. Links to pages the user may not open
are hidden, based on `dynamicContent.can`.

**Vue**, in `resources/js/components/AppSidebar.vue`:

```vue
import NavCollections from '@/components/dynamic-content/NavCollections.vue';
<!-- ... -->
<NavMain :items="mainNavItems" />
<NavCollections />
```

**React**, in `resources/js/components/app-sidebar.tsx`:

```tsx
import { NavCollections } from '@/components/dynamic-content/nav-collections';

// ...
<NavMain items={mainNavItems} />
<NavCollections />
```

For the Users section, add `is_admin: boolean` to the `User` type in `resources/js/types/auth.ts` and a link for
admins to `mainNavItems` in the same sidebar file.

**Vue**, with `mainNavItems` as a `computed`:

```ts
import { index as usersIndex } from '@/routes/users';

...(page.props.auth.user.is_admin
    ? [{ title: 'Users', href: usersIndex(), icon: Users }]
    : []),
```

**React**, with `mainNavItems` moved inside the `AppSidebar` component, because it needs `usePage()`:

```tsx
import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid, Users } from 'lucide-react';
import { index as usersIndex } from '@/routes/users';

export function AppSidebar() {
    const { auth } = usePage().props;

    const mainNavItems: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
        ...(auth.user.is_admin
            ? [{ title: 'Users', href: usersIndex(), icon: Users }]
            : []),
    ];

    // ...
}
```

Then run `npm run dev` or `npm run build`.

### Updating the frontend files

The pages and components are copied to `resources/js` of the app. To replace them with the versions of an updated
package, publish them again. This overwrites your changes to them:

```bash
php artisan vendor:publish --tag=dynamic-content-vue --force     # Vue
php artisan vendor:publish --tag=dynamic-content-react --force   # React
```

### Pages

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

Read a setting with `$field->setting('style')` (falls back to the declared default) or, in a Vue or
React input, `field.settings?.style`. Unknown keys are dropped when the field is saved.

2. Register it in `config/dynamic-content.php` under `field_types`, or from a service provider of your app:
   `app(FieldTypeRegistry::class)->register(BooleanField::class);`
3. Add a Vue or React input in `resources/js/components/dynamic-content/fields/` and register it in `fields/index.ts`:

```ts
boolean: { component: BooleanInput },
```

Input components receive `field`, `id` and `invalid`. Vue inputs use `v-model`; React inputs receive `value` and
`onChange`, typed by `FieldInputProps`:

```tsx
// fields/boolean-input.tsx
import type { FieldInputProps } from './types';
import { Checkbox } from '@/components/ui/checkbox';

export default function BooleanInput({ value, onChange, id, invalid }: FieldInputProps) {
    return (
        <Checkbox
            id={id}
            checked={!!value}
            aria-invalid={invalid || undefined}
            onCheckedChange={(checked) => onChange(checked === true)}
        />
    );
}
```

Set `handlesMultiple: true` in `fields/index.ts` if the component edits the whole array of a multiple field itself; otherwise the form renders one input per value.

## Media

Files are stored under `media/{directory}/` on the public disk (`public = true`, direct URL) or the
private disk (served only to signed-in users by `dynamic-content.media.file`). Disks, the root folder,
the maximum size and blocked extensions (php, html, js, executables, …) are set under `media` in
`config/dynamic-content.php`. File names are slugged and made unique (`photo.png`, `photo-1.png`, …).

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

## Languages

All texts are in language files.

| Part                                                     | File                                               |
| -------------------------------------------------------- | -------------------------------------------------- |
| Backend: messages, validation errors, field types, email | `lang/en/*.php` in this package                    |
| Frontend: the Vue or React pages and components          | `resources/js/components/dynamic-content/lang/en.ts` in the app |

**Backend.** Publish the files to change them in `lang/vendor/dynamic-content/en`:

```bash
php artisan vendor:publish --tag=dynamic-content-lang
```

For another language, translate a copy of the `en` folder, e.g. `lang/vendor/dynamic-content/mk`. Texts that are
missing come from the app's `fallback_locale`, so keep that on `en`. In code: `__('dynamic-content::messages.entry_created')`.

**Frontend.** Copy `lang/en.ts`, translate it and add it to `languages` in `i18n.ts`. TypeScript reports missing
texts. The language is that of `<html lang>`, which the starter kit sets to the app's locale.

**Vue:**

```vue
<script setup lang="ts">
import { t } from '@/components/dynamic-content/i18n';
import { Trans } from '@/components/dynamic-content/Trans';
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

**React:**

```tsx
import { t } from '@/components/dynamic-content/i18n';
import { Trans } from '@/components/dynamic-content/trans';

<>
    {t('common.editNamed', { name: user.name })}
    {t('entries.count', { count: 3 })}
    {/* With an element inside the sentence */}
    <Trans message="entries.addFieldsFirst" values={{ fields: <a href="/fields">fields</a> }} />
</>
```

Publishing the frontend files again with `--force` overwrites changes to `en.ts` and `i18n.ts`. Names and content that
people enter are not translated, and neither are the artisan commands.

## Tests

```bash
composer install
composer test
```
