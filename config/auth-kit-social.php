<?php

declare(strict_types=1);

return [
    /*
    | The subject (owning) model that social identities link to. Usually your
    | User model. Used as the default subject_type when creating identities.
    */
    'subject_model' => env('AUTH_KIT_SOCIAL_SUBJECT', 'App\\Models\\User'),

    /*
    | Providers you enable, matching your config/services.php Socialite keys
    | (github, google, facebook, ...). Requests for providers not in this list
    | are rejected, so a typo in a URL can't reach an unconfigured driver.
    */
    'providers' => [
        // 'github',
        // 'google',
    ],

    /*
    | Where to send the user after a successful callback (the app usually
    | overrides this or handles it in an after:social.login hook).
    */
    'redirect_after' => env('AUTH_KIT_SOCIAL_REDIRECT', '/'),
];
