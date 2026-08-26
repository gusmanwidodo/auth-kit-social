<?php

declare(strict_types=1);

namespace Gusmanwidodo\AuthKitSocial\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A linked OAuth identity. Tokens are encrypted at rest via `encrypted` casts,
 * so the raw ciphertext is what lands in the database.
 *
 * @property int $id
 * @property string $provider
 * @property string $provider_id
 * @property string $subject_type
 * @property int $subject_id
 * @property string|null $nickname
 * @property string|null $name
 * @property string|null $email
 * @property string|null $avatar
 * @property string|null $token
 * @property string|null $refresh_token
 * @property int|null $expires_at
 */
class SocialIdentity extends Model
{
    protected $table = 'auth_kit_social_identities';

    protected $fillable = [
        'provider', 'provider_id', 'subject_type', 'subject_id',
        'nickname', 'name', 'email', 'avatar',
        'token', 'refresh_token', 'expires_at',
    ];

    protected $casts = [
        'subject_id' => 'integer',
        'expires_at' => 'integer',
        // Encrypt OAuth secrets at rest.
        'token' => 'encrypted',
        'refresh_token' => 'encrypted',
    ];
}
