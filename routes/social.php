<?php

declare(strict_types=1);

use Gusmanwidodo\AuthKitSocial\Http\SocialController;
use Illuminate\Support\Facades\Route;

// Mounted under "{prefix}/social" by the Auth-Kit core (default: /auth-kit/social).
Route::get('/{provider}/redirect', [SocialController::class, 'redirect'])->name('auth-kit.social.redirect');
Route::get('/{provider}/callback', [SocialController::class, 'callback'])->name('auth-kit.social.callback');
Route::post('/{provider}/link', [SocialController::class, 'link'])->name('auth-kit.social.link');
Route::post('/{provider}/unlink', [SocialController::class, 'unlink'])->name('auth-kit.social.unlink');
