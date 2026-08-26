<?php

declare(strict_types=1);

namespace Gusmanwidodo\AuthKitSocial;

use Gusmanwidodo\AuthKit\AuthManager;
use Gusmanwidodo\AuthKitSocial\Models\SocialIdentity;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use RuntimeException;

/**
 * Thin wrapper over Laravel Socialite that owns identity LINKING and storage.
 *
 * Socialite does the OAuth handshake and hands us a normalized user; this
 * manager maps that to a local subject and persists the link, running the core
 * hook pipeline so other plugins (audit, permissions, organization) can react
 * or veto. See ADR 005.
 */
class SocialManager
{
    public function __construct(
        private readonly AuthManager $auth,
    ) {
    }

    /**
     * Resolve a Socialite user for a provider into a linked identity, creating
     * or updating the stored identity.
     *
     * Flow:
     *  1. If an identity already exists for (provider, provider_id) -> refresh
     *     its stored profile/tokens and return it (returning login).
     *  2. Otherwise run the `before:social.login` hook. The hook MUST supply a
     *     subject to link to (subject_type + subject_id) — typically the app
     *     finds-or-creates its user there. A hook may also veto by setting
     *     'allow' => false.
     *
     * @return SocialIdentity the linked identity
     *
     * @throws RuntimeException if vetoed or no subject was resolved for a new identity
     */
    public function authenticate(string $provider, SocialiteUser $user): SocialIdentity
    {
        $existing = SocialIdentity::query()
            ->where('provider', $provider)
            ->where('provider_id', (string) $user->getId())
            ->first();

        if ($existing !== null) {
            $existing->fill($this->profileFrom($user))->save();

            $this->auth->runAfter('social.login', [
                'provider' => $provider,
                'identity_id' => $existing->id,
                'subject_type' => $existing->subject_type,
                'subject_id' => $existing->subject_id,
                'new' => false,
            ]);

            return $existing;
        }

        // New identity: ask the app (via hook) which subject to link to.
        $context = $this->auth->runBefore('social.login', [
            'provider' => $provider,
            'provider_id' => (string) $user->getId(),
            'email' => $user->getEmail(),
            'name' => $user->getName(),
            'nickname' => $user->getNickname(),
            'allow' => true,
            // The hook fills these in:
            'subject_type' => null,
            'subject_id' => null,
        ]);

        if ($context->get('allow') === false) {
            throw new RuntimeException('Social login vetoed by a before:social.login hook.');
        }

        $subjectType = $context->get('subject_type');
        $subjectId = $context->get('subject_id');

        if ($subjectType === null || $subjectId === null) {
            throw new RuntimeException(
                'No subject resolved for a new social identity. A before:social.login hook '
                . 'must set subject_type and subject_id (find-or-create your user there).'
            );
        }

        $identity = SocialIdentity::create(array_merge(
            [
                'provider' => $provider,
                'provider_id' => (string) $user->getId(),
                'subject_type' => (string) $subjectType,
                'subject_id' => (int) $subjectId,
            ],
            $this->profileFrom($user),
        ));

        $this->auth->runAfter('social.login', [
            'provider' => $provider,
            'identity_id' => $identity->id,
            'subject_type' => $identity->subject_type,
            'subject_id' => $identity->subject_id,
            'new' => true,
        ]);

        return $identity;
    }

    /**
     * Explicitly link a provider identity to a known subject (e.g. "connect
     * another account" while already logged in). Idempotent per (provider,
     * provider_id).
     */
    public function link(string $provider, SocialiteUser $user, string $subjectType, int $subjectId): SocialIdentity
    {
        return SocialIdentity::updateOrCreate(
            [
                'provider' => $provider,
                'provider_id' => (string) $user->getId(),
            ],
            array_merge(
                ['subject_type' => $subjectType, 'subject_id' => $subjectId],
                $this->profileFrom($user),
            ),
        );
    }

    /** Remove a linked identity from a subject. */
    public function unlink(string $provider, string $subjectType, int $subjectId): void
    {
        SocialIdentity::query()
            ->where('provider', $provider)
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->delete();
    }

    /**
     * All identities linked to a subject.
     *
     * @return \Illuminate\Support\Collection<int, SocialIdentity>
     */
    public function identitiesFor(string $subjectType, int $subjectId)
    {
        return SocialIdentity::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->get();
    }

    /**
     * Map a Socialite user to our stored profile columns.
     *
     * @return array<string, mixed>
     */
    private function profileFrom(SocialiteUser $user): array
    {
        return [
            'nickname' => $user->getNickname(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'avatar' => $user->getAvatar(),
            'token' => $user->token ?? null,
            'refresh_token' => $user->refreshToken ?? null,
            'expires_at' => isset($user->expiresIn) ? now()->timestamp + (int) $user->expiresIn : null,
        ];
    }
}
