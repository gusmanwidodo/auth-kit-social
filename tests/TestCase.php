<?php

declare(strict_types=1);

namespace Gusmanwidodo\AuthKitSocial\Tests;

use Gusmanwidodo\AuthKit\AuthKitServiceProvider;
use Gusmanwidodo\AuthKitSocial\SocialServiceProvider;
use Laravel\Socialite\SocialiteServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            AuthKitServiceProvider::class,
            SocialiteServiceProvider::class,
            SocialServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        // A real APP_KEY is required so `encrypted` casts work in tests.
        $app['config']->set('app.key', 'base64:' . base64_encode(random_bytes(32)));

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Enable the providers used in tests.
        $app['config']->set('auth-kit-social.providers', ['github', 'google']);
    }
}
