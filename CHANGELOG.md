# Changelog

All notable changes to `laravel-miro` will be documented in this file.

## v14.0.0 - 2026-12-08

The version jumps from v0.x to v14 to align with the codebar package fleet.

### Breaking
- PHP 8.5 and Laravel 13 are required; older versions are no longer supported.
- Saloon 3, the Saloon Laravel plugin 3 and Pest 3 are no longer allowed (they cannot install on PHP 8.5 / Laravel 13).

### Added
- PHP 8.6 and later are supported (`require.php` `^8.5`).

### Dependencies
- Direct dependencies are already at their newest allowed versions; the tracked `composer.lock` is unchanged.
