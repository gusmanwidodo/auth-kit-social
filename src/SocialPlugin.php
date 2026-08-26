<?php

declare(strict_types=1);

namespace Gusmanwidodo\AuthKitSocial;

use Gusmanwidodo\AuthKit\Contracts\AuthPlugin;
use Gusmanwidodo\AuthKit\Contracts\HasRoutes;
use Gusmanwidodo\AuthKit\Contracts\HasSchema;

/**
 * Social / OAuth login plugin: a thin wrapper over Laravel Socialite that
 * stores linked identities and runs login hooks. See ADR 005.
 */
class SocialPlugin implements AuthPlugin, HasSchema, HasRoutes
{
    public function id(): string
    {
        return 'social';
    }

    public function boot(): void
    {
        // No container-time wiring; SocialManager is a singleton.
    }

    public function migrationPaths(): array
    {
        return [__DIR__ . '/../database/migrations'];
    }

    public function routePaths(): array
    {
        return [__DIR__ . '/../routes/social.php'];
    }
}
