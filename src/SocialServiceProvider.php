<?php

declare(strict_types=1);

namespace Gusmanwidodo\AuthKitSocial;

use Gusmanwidodo\AuthKit\AuthManager;
use Illuminate\Support\ServiceProvider;

/**
 * Self-registers the social plugin into the Auth-Kit core registry and binds
 * the SocialManager singleton. Depends on laravel/socialite for the OAuth
 * handshake (its provider is auto-discovered).
 */
class SocialServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/auth-kit-social.php', 'auth-kit-social');

        $this->app->singleton(SocialManager::class, function ($app): SocialManager {
            return new SocialManager($app->make(AuthManager::class));
        });

        $this->app->alias(SocialManager::class, 'auth-kit-social');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/auth-kit-social.php' => $this->app->configPath('auth-kit-social.php'),
        ], 'auth-kit-social-config');

        $manager = $this->app->make(AuthManager::class);
        $registry = $manager->registry();

        if (! $registry->has('social')) {
            $registry->register(new SocialPlugin());
        }
    }
}
