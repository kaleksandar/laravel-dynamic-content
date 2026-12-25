<?php

namespace DynamicContent;

use DynamicContent\Console\InstallCommand;
use DynamicContent\Console\MakeAdminCommand;
use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Models\Collection;
use DynamicContent\Models\Entry;
use DynamicContent\Models\Media;
use DynamicContent\Support\LinkManager;
use DynamicContent\Support\MediaManager;
use DynamicContent\Support\SchemaManager;
use DynamicContent\Support\StarterKit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class DynamicContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dynamic-content.php', 'dynamic-content');

        $this->app->singleton(FieldTypeRegistry::class, function ($app) {
            $registry = new FieldTypeRegistry;

            foreach ($app['config']->get('dynamic-content.field_types', []) as $type) {
                $registry->register($type);
            }

            return $registry;
        });

        $this->app->singleton(SchemaManager::class);
        $this->app->singleton(MediaManager::class);
        $this->app->singleton(LinkManager::class);
        $this->app->singleton(ContentManager::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'dynamic-content');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Clear links to deleted users.
        Event::listen(
            'eloquent.deleted: '.LinkManager::userModel(),
            fn (Model $user) => app(LinkManager::class)->clearUser($user),
        );

        if (config('dynamic-content.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

            // Collections for the dashboard sidebar (one link per collection), and what the user may manage.
            Inertia::share('dynamicContent', fn () => Auth::check() ? [
                'collections' => Gate::denies('manage-entries') ? [] : rescue(
                    fn () => Collection::query()->orderByRaw('lower(name)')->orderBy('id')->get(['id', 'name', 'handle']),
                    [],
                    false,
                ),
                'can' => [
                    'collections' => Gate::allows('manage-collections'),
                    'entries' => Gate::allows('manage-entries'),
                    'media' => Gate::allows('manage-media'),
                ],
            ] : null);
        }

        // The app's own service providers boot later, so they can redefine these gates.
        foreach (['manage-users', 'manage-collections', 'manage-entries', 'manage-media'] as $ability) {
            Gate::define($ability, fn (Model $user): bool => (bool) $user->getAttribute('is_admin'));
        }

        $this->defineApiGates();

        if (config('dynamic-content.api.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        if (config('dynamic-content.users.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/users.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/dynamic-content.php' => config_path('dynamic-content.php'),
            ], 'dynamic-content-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/dynamic-content'),
            ], 'dynamic-content-lang');

            // Only the frontend this app can use.
            foreach (StarterKit::installed() as $kit) {
                $this->publishes($kit->files(), $kit->publishTag());
            }

            $this->commands([InstallCommand::class, MakeAdminCommand::class]);
        }
    }

    /**
     * Who can use the website endpoints. By default the people who manage the content, and
     * everyone (also guests) for reading public collections. The app can redefine each gate.
     */
    protected function defineApiGates(): void
    {
        $can = fn (?Model $user, string ...$abilities): bool => Gate::forUser($user)->any($abilities);

        Gate::define('api-view-entries', fn (?Model $user, Collection $collection): bool => in_array($collection->handle, config('dynamic-content.api.public_collections', []), true)
            || $can($user, 'manage-entries'));
        Gate::define('api-create-entry', fn (?Model $user, Collection $collection): bool => $can($user, 'manage-entries'));
        Gate::define('api-update-entry', fn (?Model $user, Collection $collection, Entry $entry): bool => $can($user, 'manage-entries'));
        Gate::define('api-delete-entry', fn (?Model $user, Collection $collection, Entry $entry): bool => $can($user, 'manage-entries'));

        Gate::define('api-view-media', fn (?Model $user): bool => $can($user, 'manage-media', 'manage-entries'));
        Gate::define('api-view-private-media', fn (?Model $user): bool => $can($user, 'manage-media', 'manage-entries'));
        Gate::define('api-upload-media', fn (?Model $user): bool => $can($user, 'manage-media'));
        Gate::define('api-update-media', fn (?Model $user, Media $media): bool => $can($user, 'manage-media'));
        Gate::define('api-delete-media', fn (?Model $user, Media $media): bool => $can($user, 'manage-media'));
    }
}
