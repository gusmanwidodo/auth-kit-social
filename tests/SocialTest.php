<?php

declare(strict_types=1);

use Gusmanwidodo\AuthKit\AuthManager;
use Gusmanwidodo\AuthKit\Contracts\AuthPlugin;
use Gusmanwidodo\AuthKit\Contracts\HasHooks;
use Gusmanwidodo\AuthKitSocial\Models\SocialIdentity;
use Gusmanwidodo\AuthKitSocial\SocialManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

uses(RefreshDatabase::class);

/** Build a fake Socialite OAuth 2.0 user. */
function fakeSocialiteUser(string $id, string $email, string $name = 'Test User'): SocialiteUser
{
    $u = (new SocialiteUser)->map([
        'id' => $id,
        'nickname' => 'tester',
        'name' => $name,
        'email' => $email,
        'avatar' => 'https://example.com/a.png',
    ]);
    $u->setToken('access-token-' . $id)->setRefreshToken('refresh-' . $id)->setExpiresIn(3600);

    return $u;
}

/**
 * Register a before:social.login hook that resolves/creates a subject. We
 * simulate the app's "find or create user" by using a fixed subject per email.
 */
function registerSubjectResolver(callable $resolver): void
{
    app(AuthManager::class)->registry()->register(new class($resolver) implements AuthPlugin, HasHooks {
        public function __construct(private $resolver) {}
        public function id(): string { return 'test-subject-resolver'; }
        public function boot(): void {}
        public function beforeHooks(): array
        {
            return ['social.login' => function ($ctx) {
                [$type, $id] = ($this->resolver)($ctx->get('email'), $ctx->get('provider_id'));
                if ($type === null) { $ctx->set('allow', false)->stop(); return; }
                $ctx->set('subject_type', $type)->set('subject_id', $id);
            }];
        }
        public function afterHooks(): array { return []; }
    });
}

it('self-registers the social plugin and runs its migration', function () {
    expect(app(AuthManager::class)->registry()->has('social'))->toBeTrue()
        ->and(SocialIdentity::count())->toBe(0);
});

// ---- NEW LOGIN creates an identity (subject resolved via hook) ----

it('creates a new identity on first login, using the hook-resolved subject', function () {
    registerSubjectResolver(fn ($email, $pid) => ['App\\User', 1]);

    $identity = app(SocialManager::class)->authenticate('github', fakeSocialiteUser('gh-1', 'a@example.com'));

    expect($identity->provider)->toBe('github')
        ->and($identity->provider_id)->toBe('gh-1')
        ->and($identity->subject_type)->toBe('App\\User')
        ->and($identity->subject_id)->toBe(1)
        ->and(SocialIdentity::count())->toBe(1);
});

// ---- RETURNING LOGIN resolves the existing subject, no new row ----

it('resolves the existing subject on returning login (no duplicate)', function () {
    registerSubjectResolver(fn ($email, $pid) => ['App\\User', 1]);
    $manager = app(SocialManager::class);

    $manager->authenticate('github', fakeSocialiteUser('gh-1', 'a@example.com'));
    $again = $manager->authenticate('github', fakeSocialiteUser('gh-1', 'a@example.com', 'Renamed'));

    expect(SocialIdentity::count())->toBe(1)
        ->and($again->subject_id)->toBe(1)
        ->and($again->name)->toBe('Renamed'); // profile refreshed
});

// ---- MULTI-PROVIDER: same subject links a second provider ----

it('links a second provider as an additional identity for the same subject', function () {
    registerSubjectResolver(fn ($email, $pid) => ['App\\User', 7]);
    $manager = app(SocialManager::class);

    $manager->authenticate('github', fakeSocialiteUser('gh-9', 'x@example.com'));
    $manager->authenticate('google', fakeSocialiteUser('go-9', 'x@example.com'));

    $identities = $manager->identitiesFor('App\\User', 7);
    expect($identities)->toHaveCount(2)
        ->and($identities->pluck('provider')->all())->toContain('github', 'google');
});

// ---- TOKENS ENCRYPTED AT REST ----

it('stores oauth tokens encrypted at rest', function () {
    registerSubjectResolver(fn ($email, $pid) => ['App\\User', 1]);
    app(SocialManager::class)->authenticate('github', fakeSocialiteUser('gh-enc', 'e@example.com'));

    // Raw DB value must NOT equal the plaintext token.
    $raw = DB::table('auth_kit_social_identities')->where('provider_id', 'gh-enc')->value('token');
    expect($raw)->not->toBe('access-token-gh-enc')
        ->and($raw)->not->toBeNull();

    // But the model decrypts it transparently.
    $identity = SocialIdentity::where('provider_id', 'gh-enc')->first();
    expect($identity->token)->toBe('access-token-gh-enc');
});

// ---- UNLINK ----

it('unlinks an identity from a subject', function () {
    registerSubjectResolver(fn ($email, $pid) => ['App\\User', 5]);
    $manager = app(SocialManager::class);
    $manager->authenticate('github', fakeSocialiteUser('gh-u', 'u@example.com'));

    expect($manager->identitiesFor('App\\User', 5))->toHaveCount(1);

    $manager->unlink('github', 'App\\User', 5);

    expect($manager->identitiesFor('App\\User', 5))->toHaveCount(0);
});

// ---- HOOK VETO ----

it('lets a before:social.login hook veto the login', function () {
    // Resolver returns null subject -> hook vetoes.
    registerSubjectResolver(fn ($email, $pid) => [null, null]);

    expect(fn () => app(SocialManager::class)->authenticate('github', fakeSocialiteUser('gh-v', 'v@example.com')))
        ->toThrow(RuntimeException::class);

    expect(SocialIdentity::count())->toBe(0);
});

it('throws when no subject is resolved for a new identity', function () {
    // No resolver registered at all -> subject stays null -> error.
    expect(fn () => app(SocialManager::class)->authenticate('github', fakeSocialiteUser('gh-none', 'n@example.com')))
        ->toThrow(RuntimeException::class);
});

// ---- HTTP callback via Socialite::fake() ----

it('handles the OAuth callback over HTTP using Socialite::fake()', function () {
    registerSubjectResolver(fn ($email, $pid) => ['App\\User', 42]);

    Socialite::fake('github', fakeSocialiteUser('gh-http', 'http@example.com'));

    $this->getJson('/auth-kit/social/github/callback')
        ->assertOk()
        ->assertJson(['ok' => true, 'provider' => 'github', 'subject_type' => 'App\\User', 'subject_id' => 42]);

    expect(SocialIdentity::where('provider_id', 'gh-http')->exists())->toBeTrue();
});

it('rejects a callback for a provider not enabled in config', function () {
    // 'twitter' is not in the configured providers list.
    $this->getJson('/auth-kit/social/twitter/callback')->assertNotFound();
});
