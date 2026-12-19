# Changelog

## 2.0.0 - Sirius Utils

### Added

- Use immutable wrappers for strings, numbers, dates and arrays through global helpers or the Sirius facade.
- Install the `sirius-utils-development` skill through Laravel Boost or manage project copies with Artisan.

### Breaking changes from Sirius Helpers 1.3.0

**Before upgrading**, back up stored data and keep a working copy of the old application with its keys. Use that copy to decode legacy URL values and decrypt stored fields. Re-encode and re-encrypt them with Sirius Utils, then verify round trips before switching traffic.

#### Installation and configuration

- Replace `sirius-program/sirius-helpers` with `sirius/utils`. Composer prevents installing both because they define the same global helpers.
- Upgrade to PHP 8.3 or later and Laravel 12 or 13. Enable Intl, Mbstring and OpenSSL.
- Replace the namespace prefix `SiriusProgram\SiriusHelpers` with `Sirius\Utils`. Update facade imports to `Sirius\Utils\Facades\Sirius` and any manual provider registration to `Sirius\Utils\SiriusServiceProvider`.
- Publish configuration with `--tag=sirius-utils-config` and move settings to `config/sirius-utils.php`. Rename `COUNTRY_CODE` and `CURRENCY_LOCALE` to `SIRIUS_UTILS_COUNTRY_CODE` and `SIRIUS_UTILS_CURRENCY_LOCALE`. Set the latter to `id_ID` to preserve the old default. Otherwise, formatting uses the application locale.

#### Entry points and return values

- `sirius($data)` now returns `Sirius\Utils\Input`. Replace `of($data)` with a fresh helper call. Passing `null` explicitly to an input method overrides the stored value.
- Update type hints from `StringHelpers`, `NumberHelpers`, `DateTimeHelpers` and `ArrayHelpers` to `SiriusString`, `SiriusNumber`, `SiriusDateTime` and `SiriusArray` under `Sirius\Utils\Support`. Create wrappers with the global helpers or `make()`.
- Transformations leave the original wrapper unchanged. Assign the result, for example `$name = $name->toInitials()`. Replace `get()` with `value()` to read the current value.
- Update named arguments. The four typed helpers now take `data:`, number formatting methods take `locale:` and `sortKeyByListOf()` takes `listOfKeys:`.

#### Strings and phone numbers

- Replace `encrypt()` and `decrypt()` with `aesEncrypt()` and `aesDecrypt()`. The new authenticated format requires a 32-byte application key. Legacy ciphertext is incompatible.
- `urlSafe()` now produces unpadded Base64URL. `urlUnsafe()` expects canonical Base64URL and cannot reliably decode legacy links.
- Replace `isPartOfPhoneNumber()` with `isPhoneNumberFragment()`. Both `toPhoneNumber()` and `sanitizePhoneNumber()` now require a valid full number and the optional `giggsey/libphonenumber-for-php` package.
- `toInitials()` no longer pads short results with spaces. Negative lengths are invalid. Use `0` for all initials.

#### Numbers, dates and arrays

- Replace `setLocale()` with a locale argument on `format()`, `toCurrency()` or `spell()`. Use `SiriusNumber::parseLocalized()` for localized input.
- `toCent()` rounds half up to whole cents. `fromCent()` returns a wrapper containing a decimal string and no longer accepts `impactOriginalNumber`. Both operate on the current value and preserve the original input.
- Replace `toDateTime($fromFormat)` and `toCarbon($fromFormat)` by parsing custom formats before calling `sDateTime()`. The new `toCarbon()` returns a mutable Carbon instance and ends the wrapper chain. Use `SiriusDateTime::fromTimestamp()` for Unix timestamps.
- Sunday changed from `0` to `7` in `START_WITH_SUNDAY` and the default `getAllDays()` result. Update numeric lookups and serialized calendars.
- `sortKeyByListOf([])` now preserves all entries. Pass an explicit empty array to `sArray([])` when the desired result is empty.

#### Utilities

- Replace `getCountryDetail()` with `getCountry()` and configure `REST_COUNTRIES_API_KEY`. The result is a REST Countries v5 record. Read `codes.alpha_2` and `names.common` instead of the old flat `code` and localized `name`. The old `dailingCode` key is gone.
- `setNullIfBlank()` now treats whitespace-only strings as blank. With `keepZero: true`, it also preserves `0.0` and `'0'`.
- `calculateDistanceInMeters()` throws `InvalidInputException` for out-of-range coordinates, non-finite inputs or a non-positive radius.

## 1.3.0 - 2026-08-16

- Add support for Laravel 11, 12 and 13
- Add support for PHP 8.2, 8.3, 8.4 and 8.5
- Make libphonenumber-for-php dependency as optional
- Refactor some of the helpers
- ArrayHelpers:
    - Make it iterable
    - Rename toArray() to toArr() and fixed it to returns Laravel's Arr

## 1.2.0 - 2026-05-16

- Implement rector and peck configuration for code consistency
- Add support for Laravel 13
- Add new Array Helper

## 1.1.8 - 2025-07-30

- Add support for Laravel 12

## 1.1.7

- Add code and name country to getCountryDetail() helper

## 1.1.6

- Optimize the sanitizePhoneNumber() helper

## 1.1.5

- Add getCountryDetail() to Sirius static helpers
- Update dependency for testing through GitHub Action
- Optimize the sanitizePhoneNumber() helper

## 1.1.4

- Add parameter countryCode to toPhoneNumber() and sanitizePhoneNumber() methods

## 1.1.3

- Add isPartOfPhoneNumber() to StringHelpers
- Change sanitizePhoneNumber() so it can sanitize even if the given string is not a valid phone number

## 1.1.2

- Add toInitials() to StringHelpers

## 1.1.1

- Add cent converter to NumberHelpers
- Add setNullIfBlank() to Sirius

## 1.1.0

- Add country code config for phone number
- Method naming consistency
- Provide testing
- Bugfixes

## 1.0.0

- Initial release
