<?php

namespace DynamicContent\Support;

use Composer\InstalledVersions;
use DynamicContent\Exceptions\SchemaChangeDenied;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Lets only the app and this package's own dashboard change entry tables, not other
 * Composer packages.
 *
 * This guards the API of this package. PHP cannot isolate packages from each other, so it
 * does not stop a package from using the database directly or from evading it on purpose.
 *
 * @internal
 */
final class SchemaGuard
{
    /** Packages that only pass calls on: the code that called them is what counts. */
    private const TRANSPARENT = [
        'laravel/framework', 'illuminate/*', 'laravel/serializable-closure',
        'laravel/tinker', 'psy/psysh', 'symfony/console',
    ];

    /** @var array<string, string>|null install path => package name */
    private static ?array $packages = null;

    /** Throws unless the nearest calling code belongs to the app or this package's dashboard. */
    public static function ensureCallerIsAllowed(): void
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $file = $frame['file'] ?? null;

            if ($file !== null && ! self::isOwnFile($file)) {
                $package = self::packageOf($file);

                if ($package === null) {
                    return; // App code.
                }

                if (! Str::is(self::TRANSPARENT, $package)) {
                    throw SchemaChangeDenied::forCaller($package);
                }
            }

            // Dispatched by the router to this package's controllers. Everything further
            // out is middleware, which may well come from other packages.
            if (($frame['class'] ?? null) === Route::class && $frame['function'] === 'runController') {
                return;
            }
        }
    }

    /**
     * Field types define table columns, so they must come from the app or this package.
     *
     * @param  class-string  $class
     */
    public static function ensureFieldTypeIsAllowed(string $class): void
    {
        $file = (new ReflectionClass($class))->getFileName();

        if ($file === false || self::isOwnFile($file)) {
            return;
        }

        if ($package = self::packageOf($file)) {
            throw SchemaChangeDenied::forFieldType($class, $package);
        }
    }

    private static function isOwnFile(string $file): bool
    {
        return str_starts_with($file, dirname(__DIR__).DIRECTORY_SEPARATOR);
    }

    /** Name of the installed package a file belongs to, or null for the app's own files. */
    private static function packageOf(string $file): ?string
    {
        foreach (self::$packages ??= self::installedPackages() as $path => $package) {
            if (str_starts_with($file, $path)) {
                return $package;
            }
        }

        return null;
    }

    /** @return array<string, string> */
    private static function installedPackages(): array
    {
        $packages = [];

        foreach (InstalledVersions::getAllRawData() as $installed) {
            foreach ($installed['versions'] as $name => $package) {
                // Real paths, because path repositories are symlinked into vendor.
                $path = isset($package['install_path']) ? realpath($package['install_path']) : false;

                if ($path !== false && $name !== $installed['root']['name']) {
                    $packages[$path.DIRECTORY_SEPARATOR] = $name;
                }
            }
        }

        // Longest path first, so a package nested in another one is matched correctly.
        uksort($packages, fn (string $a, string $b) => strlen($b) <=> strlen($a));

        return $packages;
    }
}
