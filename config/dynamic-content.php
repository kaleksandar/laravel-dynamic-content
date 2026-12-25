<?php

use DynamicContent\FieldTypes\CheckboxesField;
use DynamicContent\FieldTypes\CollectionsField;
use DynamicContent\FieldTypes\EntriesField;
use DynamicContent\FieldTypes\FloatField;
use DynamicContent\FieldTypes\IntegerField;
use DynamicContent\FieldTypes\MarkdownField;
use DynamicContent\FieldTypes\MediaField;
use DynamicContent\FieldTypes\RadioField;
use DynamicContent\FieldTypes\RangeField;
use DynamicContent\FieldTypes\SelectField;
use DynamicContent\FieldTypes\StringField;
use DynamicContent\FieldTypes\TextField;
use DynamicContent\FieldTypes\ToggleField;
use DynamicContent\FieldTypes\UsersField;

return [

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | The dashboard routes are registered under this prefix and middleware.
    | Route names are always prefixed with "dynamic-content.". Most also need
    | the "manage-collections", "manage-entries" or "manage-media" gate
    | (admins, unless your app defines those gates itself).
    |
    */

    'routes' => [
        'enabled' => true,
        'prefix' => 'content',
        'middleware' => ['web', 'auth', 'verified'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Website endpoints
    |--------------------------------------------------------------------------
    |
    | JSON endpoints for the public side of your app. Everyone, also guests, can
    | read ALL entries and fields of the collections whose handles are listed in
    | "public_collections". Everything else is decided by the "api-*" gates (see
    | the README). The "web" middleware gives you the session and CSRF protection.
    |
    */

    'api' => [
        'enabled' => true,
        'prefix' => 'api/content',
        'middleware' => ['web', 'throttle:120,1'],
        'public_collections' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Field types
    |--------------------------------------------------------------------------
    |
    | Every class listed here must extend DynamicContent\FieldTypes\FieldType
    | and be defined in your app: types from other packages are refused.
    | Add your own types here (or call DynamicContent\FieldTypes\FieldTypeRegistry::register()
    | from your app's service provider) and add a matching input component to
    | resources/js/components/dynamic-content/fields/index.ts.
    |
    */

    'field_types' => [
        StringField::class,
        TextField::class,
        MarkdownField::class,
        IntegerField::class,
        FloatField::class,
        RangeField::class,
        ToggleField::class,
        SelectField::class,
        RadioField::class,
        CheckboxesField::class,
        MediaField::class,
        CollectionsField::class,
        EntriesField::class,
        UsersField::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Entries
    |--------------------------------------------------------------------------
    */

    'entries_per_page' => 25,

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | Public files are stored on "public_disk" and linked directly (run
    | "php artisan storage:link"); private files are stored on "private_disk"
    | and served through an authenticated dashboard route. Files are kept
    | under "directory" on both disks. "max_size" is in kilobytes.
    |
    */

    'media' => [
        'public_disk' => 'public',
        'private_disk' => 'local',
        'directory' => 'media',
        'max_size' => 10240,
        'per_page' => 48,
        'blocked_extensions' => [
            'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'phps',
            'html', 'htm', 'xhtml', 'shtml', 'js', 'mjs', 'cgi', 'pl', 'py', 'sh',
            'bash', 'exe', 'bat', 'cmd', 'com', 'msi', 'jar', 'htaccess',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Users
    |--------------------------------------------------------------------------
    |
    | The Users section is open to everyone who passes the "manage-users" gate
    | (admins, unless your app defines that gate itself). Route names are
    | "users.*" and "invitation.*". "invitation_days" is how long the emailed
    | link to set a password works.
    |
    */

    'users' => [
        'enabled' => true,
        'prefix' => 'users',
        'middleware' => ['web', 'auth', 'verified'],
        'invitation_days' => 7,
    ],

];
