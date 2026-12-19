---
name: sirius-utils-development
description: >-
    Use Sirius Utils in Laravel applications that depend on sirius/utils. Activate for package setup, migration from Sirius Helpers, API availability checks and tests, or when a task involves initials, reversible Base64URL, encrypted strings, phone normalization, exact cents, localized currency or number words, calendar labels, ordered array keys, blank normalization, coordinates or REST Countries, even without the package name. Skip unrelated Laravel work such as database index migrations.
---

# Sirius Utils Development

Help the user implement the requested behavior in their Laravel application. Respond in their language.

## Check the application first

- Confirm the direct dependency, installed version and relevant source with Composer and the local vendor directory. Read the application's conventions, tests and published configuration. When installed code differs from this guide, follow the installed API and flag the discrepancy.
- Inspect method names, parameters, defaults, return types, configuration keys and optional dependencies before writing code. Never invent an API. Explain any missing dependency, the installation command and its impact. Obtain approval for dependency changes unless already authorized.
- Prefer the existing project style. Otherwise start with a global helper for a transformation or `Sirius\Utils\Sirius` for utilities. Use plain PHP or Laravel for unsupported tasks. Avoid unrelated rewrites.
- Keep each returned wrapper. Check the expected terminal type and test observable results, error behavior and original data. Do not print secrets, log request credentials or contact live services in tests.

## Choose the smallest relevant reference

| Task | Starting point | Read |
| --- | --- | --- |
| Install, choose an entry point or convert a chain | `sirius($input)`, `toStr()` | [Getting started](references/getting-started.md) |
| Initials, reversible URLs, authenticated text or phones | `sString($text)` then `toInitials()`, `urlSafe()`, `aesEncrypt()`, `toPhoneNumber()` or `sanitizePhoneNumber()` | [String](references/string.md) |
| Exact amounts, display, cents or words | `sNumber($decimal)->toCent()` or `toCurrency()->spell()` | [Number](references/number.md) |
| Local months, weekdays and timezones | `sDateTime($date)->toLongMonth()` | [Date and time](references/date-time.md) |
| Select and order keys | `sArray($data)->sortKeysBy($keys)` | [Array](references/array.md) |
| Distance, blank values, country details | `Sirius::calculateDistanceInMeters()`, `setNullIfBlank()`, `getCountry()` | [Utilities](references/utilities.md) |
| Locale, switches, macros and cache | `config('sirius-utils')` | [Configuration](references/configuration.md) |
| Invalid input and safe debugging | Exception classes | [Exceptions](references/exceptions.md) |
| Verify behavior without external calls | Pest, PHPUnit, HTTP fakes | [Testing](references/testing.md) |
| Refactor existing Laravel code | Contract checks | [Best practices](references/best-practices.md) |
| Replace Sirius Helpers | Migration checks | [Migration](references/migration.md) |

Only open references that apply. A URL slug, an arbitrary sort, an Eloquent query and general authentication are different tasks. Ask about ambiguous intent before choosing a lossy conversion.
