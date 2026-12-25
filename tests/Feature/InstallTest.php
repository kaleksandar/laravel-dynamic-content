<?php

use DynamicContent\DynamicContentServiceProvider;
use Illuminate\Support\Facades\File;

/** An empty app that has these npm packages. */
function appWith(?array $packageJson): string
{
    $path = sys_get_temp_dir().'/dynamic-content-'.bin2hex(random_bytes(6));
    File::makeDirectory($path);

    if ($packageJson !== null) {
        File::put("{$path}/package.json", json_encode($packageJson));
    }

    app()->setBasePath($path);
    app()->getProvider(DynamicContentServiceProvider::class)->boot();

    return $path;
}

function installedFiles(string $path): array
{
    return File::isDirectory("{$path}/resources")
        ? collect(File::allFiles("{$path}/resources/js"))->map->getRelativePathname()->sort()->values()->all()
        : [];
}

/** Everything a kit should publish: its own files and the shared ones. */
function stubsOf(string $kit): array
{
    return collect(['shared', $kit])
        ->flatMap(fn ($folder) => File::allFiles(__DIR__."/../../stubs/{$folder}"))
        ->map->getRelativePathname()->sort()->values()->all();
}

afterEach(function () {
    if (str_starts_with(base_path(), sys_get_temp_dir().'/dynamic-content-')) {
        File::deleteDirectory(base_path());
    }
});

test('the frontend of the starter kit is installed', function (string $kit, array $packageJson) {
    $path = appWith($packageJson);

    $this->artisan('dynamic-content:install')->assertSuccessful();

    expect(installedFiles($path))->toBe(stubsOf($kit))
        ->and("{$path}/config/dynamic-content.php")->toBeFile();
})->with([
    'vue' => ['vue', ['dependencies' => ['@inertiajs/vue3' => '^3.0.0']]],
    'react' => ['react', ['dependencies' => ['@inertiajs/react' => '^3.0.0']]],
    'react as dev dependency' => ['react', ['devDependencies' => ['@inertiajs/react' => '^3.0.0']]],
]);

test('nothing is installed without a supported starter kit', function (?array $packageJson) {
    $path = appWith($packageJson);

    $this->artisan('dynamic-content:install')
        ->expectsOutputToContain('needs the Laravel Vue or React starter kit')
        ->assertFailed();

    expect(installedFiles($path))->toBe([])
        ->and("{$path}/config/dynamic-content.php")->not->toBeFile();
})->with([
    'no package.json' => [null],
    'svelte' => [['dependencies' => ['@inertiajs/svelte' => '^3.0.0']]],
    'react without inertia' => [['dependencies' => ['react' => '^19.0.0']]],
]);

test('an app with both has to choose', function () {
    $path = appWith(['dependencies' => ['@inertiajs/vue3' => '^3.0.0', '@inertiajs/react' => '^3.0.0']]);

    $this->artisan('dynamic-content:install')->expectsOutputToContain('--kit=react')->assertFailed();
    expect(installedFiles($path))->toBe([]);

    $this->artisan('dynamic-content:install', ['--kit' => 'react'])->assertSuccessful();
    expect(installedFiles($path))->toBe(stubsOf('react'));
});

test('a kit the app does not use is refused', function (string $kit, string $message) {
    $path = appWith(['dependencies' => ['@inertiajs/vue3' => '^3.0.0']]);

    $this->artisan('dynamic-content:install', ['--kit' => $kit])->expectsOutputToContain($message)->assertFailed();

    expect(installedFiles($path))->toBe([]);
})->with([
    ['react', "doesn't use React"],
    ['svelte', 'Unknown starter kit'],
]);

test('both kits have the same pages', function () {
    $pages = fn (string $kit) => collect(File::allFiles(__DIR__."/../../stubs/{$kit}/pages"))
        ->map(fn ($file) => preg_replace('/\.\w+$/', '', $file->getRelativePathname()))->sort()->values()->all();

    expect($pages('react'))->toBe($pages('vue'));
});
