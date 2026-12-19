# Sirius Utils

Sirius Utils provides immutable helpers for Laravel. Format money, work with dates, prepare strings and select array keys while keeping the original input available.

**[Read the documentation on GitHub](https://github.com/sirius-program/sirius-utils-docs)** for setup instructions, detailed examples and migration guidance. The [guide source](https://github.com/sirius-program/sirius-utils-docs/blob/HEAD/config/docs.php) includes method names, sample inputs and expected results.

## Installation

Use PHP 8.3–8.5 with Laravel 12 or 13 and the Intl, Mbstring and OpenSSL extensions. To install the development branch from GitHub, run these commands in your Laravel application directory.

```sh
composer config repositories.sirius-utils vcs https://github.com/sirius-program/sirius-utils.git
composer require "sirius/utils:dev-master"
```

Laravel discovers the service provider automatically. To customize defaults, run `php artisan vendor:publish --tag=sirius-utils-config`.

## Quick start

```php
$name = sString('Ada Lovelace');
$name->toInitials()->toString(); // "AL"
$name->toString(); // "Ada Lovelace"
```

Each transformation returns a new wrapper. Use `value()` for the current value, `getOriginal()` for the input or `toString()` for text. You can also start a chain with `sirius($input)` or the `Sirius\Utils\Facades\Sirius` facade.

## Helpers

| Guide | Entry point | Common tasks |
| --- | --- | --- |
| String | `sString()` | Extract initials, encode Base64URL, encrypt text and format phone numbers. |
| Number | `sNumber()` | Parse localized input, round exact decimals, format currency and spell out amounts. |
| Date & Time | `sDateTime()` | Format dates, preserve timezones and generate localized month and weekday names. |
| Array | `sArray()` | Select and reorder keys, iterate over values and export collections or JSON. |
| Sirius Utilities | `Sirius\Utils\Sirius` | Measure distances, normalize blank values and look up countries. |

Pass decimal strings for exact amounts. IDR keeps two decimal places by default. Phone formatting requires `giggsey/libphonenumber-for-php`. Country lookups require `REST_COUNTRIES_API_KEY`.

## AI Agent Skill

Select `sirius/utils` and `sirius-utils-development` in Laravel Boost, or preview a standalone installation with `php artisan sirius-utils:skills:install --agent=codex --dry-run`. Use `--agent=claude-code` for Claude Code. See the [AI Agent Skill guide](https://github.com/sirius-program/sirius-utils-docs#ai-agent-skill) for setup and updates.

## Migration and development

Sirius Utils conflicts with `sirius-program/sirius-helpers`. Before switching, back up encrypted data and verify migration with the original keys and decoder. Legacy URL encodings also need conversion. See the [migration checklist](resources/boost/skills/sirius-utils-development/references/migration.md).

From the package checkout, run `composer install` and `composer test`. After API changes, run `composer skills:generate` and `composer skills:check`.

[MIT License](LICENSE.md) · [Package changelog](CHANGELOG.md) · [Documentation changelog](https://github.com/sirius-program/sirius-utils-docs/blob/HEAD/CHANGELOG.md)
