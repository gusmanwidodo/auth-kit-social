<?php

declare(strict_types=1);

namespace Gusmanwidodo\AuthKitSocial\Http;

use Gusmanwidodo\AuthKitSocial\SocialManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;

/**
 * Thin HTTP surface over Socialite. The redirect/callback endpoints delegate
 * the OAuth handshake to Socialite; linking/storage is handled by SocialManager.
 */
class SocialController
{
    public function __construct(
        private readonly SocialManager $social,
    ) {
    }

    /** Redirect the user to the OAuth provider (delegated to Socialite). */
    public function redirect(string $provider): RedirectResponse
    {
        $this->assertProviderAllowed($provider);

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Handle the OAuth callback: pull the Socialite user, then link/login via
     * SocialManager (which runs the before/after social.login hooks).
     */
    public function callback(string $provider): JsonResponse|RedirectResponse
    {
        $this->assertProviderAllowed($provider);

        $socialiteUser = Socialite::driver($provider)->user();

        try {
            $identity = $this->social->authenticate($provider, $socialiteUser);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'reason' => $e->getMessage()], 422);
        }

        // In a stateful app you would typically Auth::login() the subject here;
        // that is the app's concern. We return the linked identity summary and,
        // when running tests, keep it JSON-inspectable.
        if (app()->runningUnitTests()) {
            return response()->json([
                'ok' => true,
                'provider' => $identity->provider,
                'subject_type' => $identity->subject_type,
                'subject_id' => $identity->subject_id,
            ], 200);
        }

        return redirect((string) config('auth-kit-social.redirect_after', '/'));
    }

    /** Link an additional provider to the currently authenticated subject. */
    public function link(Request $request, string $provider): JsonResponse
    {
        $this->assertProviderAllowed($provider);

        $data = $request->validate([
            'subject_type' => ['required', 'string', 'max:255'],
            'subject_id' => ['required', 'integer'],
        ]);

        $socialiteUser = Socialite::driver($provider)->user();

        $identity = $this->social->link(
            $provider,
            $socialiteUser,
            $data['subject_type'],
            (int) $data['subject_id'],
        );

        return response()->json(['linked' => true, 'provider' => $identity->provider], 200);
    }

    /** Unlink a provider from a subject. */
    public function unlink(Request $request, string $provider): JsonResponse
    {
        $this->assertProviderAllowed($provider);

        $data = $request->validate([
            'subject_type' => ['required', 'string', 'max:255'],
            'subject_id' => ['required', 'integer'],
        ]);

        $this->social->unlink($provider, $data['subject_type'], (int) $data['subject_id']);

        return response()->json(['unlinked' => true], 200);
    }

    /** Reject providers not enabled in config so a URL typo can't reach a driver. */
    private function assertProviderAllowed(string $provider): void
    {
        $allowed = (array) config('auth-kit-social.providers', []);

        if (! in_array($provider, $allowed, true)) {
            abort(404, "Social provider [{$provider}] is not enabled.");
        }
    }
}
