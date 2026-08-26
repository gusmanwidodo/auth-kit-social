<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores linked OAuth identities. A subject (usually a user) may hold multiple
 * identities — one per provider. OAuth tokens are encrypted at rest via the
 * model's `encrypted` casts (see SocialIdentity).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_kit_social_identities', function (Blueprint $table): void {
            $table->id();
            $table->string('provider');                 // github, google, ...
            $table->string('provider_id');              // the id at the provider
            $table->string('subject_type');             // owning model class
            $table->unsignedBigInteger('subject_id');   // owning model key
            $table->string('nickname')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->text('avatar')->nullable();
            $table->text('token')->nullable();          // encrypted
            $table->text('refresh_token')->nullable();  // encrypted
            $table->unsignedInteger('expires_at')->nullable(); // unix ts
            $table->timestamps();

            // One identity per (provider, provider_id) — prevents duplicate links.
            $table->unique(['provider', 'provider_id']);
            // Hot lookup: all identities for a subject.
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_kit_social_identities');
    }
};
