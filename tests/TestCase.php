<?php

namespace DynamicContent\Tests;

use DynamicContent\DynamicContentServiceProvider;
use DynamicContent\Tests\Fixtures\ResetUserPassword;
use DynamicContent\Tests\Fixtures\User;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\FortifyServiceProvider;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as BaseTestCase;

/** Runs the package in a bare Laravel app, with stand-ins for what the starter kit provides. */
#[WithMigration]
abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            InertiaServiceProvider::class,
            FortifyServiceProvider::class,
            DynamicContentServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'auth.providers.users.model' => User::class,
            'fortify.lowercase_usernames' => true,
            'inertia.pages.paths' => [__DIR__.'/../stubs/vue/pages'],
            'inertia.testing.ensure_pages_exist' => true,
            'view.paths' => [__DIR__.'/Fixtures/views'],
        ]);

        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }
}
