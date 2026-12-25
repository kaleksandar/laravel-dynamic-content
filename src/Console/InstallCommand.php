<?php

namespace DynamicContent\Console;

use DynamicContent\Support\StarterKit;
use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'dynamic-content:install
        {--kit= : Which frontend to install, vue or react, when the app uses both}
        {--force : Overwrite already published files}';

    protected $description = 'Publish the Dynamic Content config, and the pages and components for the Vue or React starter kit';

    public function handle(): int
    {
        $kit = $this->starterKit();

        if (! $kit) {
            return self::FAILURE;
        }

        $this->call('vendor:publish', ['--tag' => 'dynamic-content-config', '--force' => $this->option('force')]);
        $this->call('vendor:publish', ['--tag' => $kit->publishTag(), '--force' => $this->option('force')]);

        [$component, $sidebar] = $kit->sidebar();

        $this->components->info("Dynamic Content installed for {$kit->name}.");
        $this->components->bulletList([
            'Add the <comment>DynamicContent\\Concerns\\IsManagedUser</comment> trait to your user model',
            'Run <comment>php artisan migrate</comment>',
            'Run <comment>php artisan storage:link</comment> so public media files have URLs',
            "Add <comment><NavCollections /></comment> (components/dynamic-content/{$component}) to resources/js/components/{$sidebar}",
            'Add a <comment>Users</comment> link for admins to the same sidebar (see the README)',
            'Run <comment>npm run dev</comment> (or build)',
        ]);

        return self::SUCCESS;
    }

    /** The kit to install, or null (with an error) when the app has none or it isn't clear which. */
    protected function starterKit(): ?StarterKit
    {
        $installed = StarterKit::installed();
        $option = $this->option('kit');

        if ($installed === []) {
            $this->components->error('Dynamic Content needs the Laravel Vue or React starter kit. Nothing was installed: package.json has neither @inertiajs/vue3 nor @inertiajs/react.');

            return null;
        }

        if ($option === null) {
            if (count($installed) > 1) {
                $this->components->error('This app uses both Vue and React. Choose one with --kit=vue or --kit=react.');

                return null;
            }

            return $installed[0];
        }

        $kit = StarterKit::tryFrom(strtolower($option));

        if (! $kit) {
            $this->components->error("Unknown starter kit \"{$option}\". Use vue or react.");

            return null;
        }

        if (! in_array($kit, $installed, true)) {
            $this->components->error("This app doesn't use {$kit->name}: package.json has no {$kit->inertiaAdapter()}.");

            return null;
        }

        return $kit;
    }
}
