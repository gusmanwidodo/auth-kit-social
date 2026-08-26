# Changelog

All notable changes to `auth-kit-social` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial social/OAuth login plugin, a thin wrapper over Laravel Socialite.
- `auth_kit_social_identities` migration: multi-provider identities, OAuth
  tokens encrypted at rest.
- `SocialManager` (authenticate/link/unlink/identitiesFor) delegating the OAuth
  handshake to Socialite and owning identity linking/storage.
- Endpoints under `/auth-kit/social/{provider}` (redirect, callback, link,
  unlink); provider allow-list guard.
- `before:social.login` / `after:social.login` core hooks (subject resolution
  and veto).
- Tests via `Socialite::fake()` (10 tests): new/returning login, multi-provider
  linking, encrypted-token-at-rest, unlink, hook veto, HTTP callback.
