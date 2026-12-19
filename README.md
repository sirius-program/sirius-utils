# Sirius Utils

Immutable string, number, date and array wrappers for PHP 8.3–8.5 and Laravel 12–13.

## Quick start

```php
use Sirius\Utils\Sirius;

$base = Sirius::number(4);
$branch = $base->map(fn (int $number) => $number * 2);

$base->value();                    // 4
$branch->value();                  // 8
$branch->reset()->value();         // 4
sirius('12.50')->string()->asNumber()->value(); // "12.50"
sArray(['id' => 7])->toString();   // {"id":7}
```

Use `sString()`, `sNumber()`, `sDateTime()` or `sArray()` for a new chain. Each transformation validates the new value. Array elements that are objects retain PHP reference semantics. The Laravel facade is `Sirius\Utils\Facades\Sirius`. Set `macros` to true in the published config to enable `str('Ada')->sirius()` and `collect([1])->sirius()`. Existing macros take precedence.

See **Getting started → Immutable wrappers** in the docs app for input precedence, output types, conversions, exceptions and debugging. Debug methods show metadata only. Treat values returned by `value()` and `getOriginal()` as potentially sensitive.

## String helpers

```php
sString('Ada Byron King')->toInitials()->value(); // AB
sString('Ada Byron King')->toInitials(0)->value(); // ABK
sString('Hello!')->urlSafe()->urlUnsafe()->value(); // Hello!
sString('+62')->isPhoneNumberFragment(); // true

$token = sString('Order 42')->aesEncrypt('orders')->toString();
sString($token)->aesDecrypt('orders')->value(); // Order 42
```

Set `macros` to true for `str('Ada Lovelace')->toInitials()`, which returns a Laravel Stringable. URL encoding accepts arbitrary bytes. Its inverse requires canonical unpadded Base64URL.

Encryption requires a 32-byte Laravel application key. The optional argument adds context to key derivation and must match at decryption time. Each call generates a random salt for HKDF-SHA256 and uses Laravel Encrypter with AES-256-CBC, a random IV and MAC verification. Store only the encoded result. The wrapper retains the original value. Keep historical keys available for migration.

### Optional phone formatting

Run `composer require giggsey/libphonenumber-for-php` in the consuming application. Only the two formatting methods need this dependency. They throw `MissingDependencyException` if it is absent and `InvalidInputException` for invalid phone numbers or regions.

```php
$phone = sString('081234567890');
$phone->toPhoneNumber(countryCode: 'ID')->value(); // +62 812-3456-7890
$phone->sanitizePhoneNumber(false, 'ID')->value(); // 6281234567890
$phone->sanitizePhoneNumber(true, 'ID')->value(); // 081234567890
```

The default region comes from `sirius-utils.country_code`. National mode follows each region’s prefix rules. Sanitization excludes extension digits. Fragment checks only test the allowed characters and presence of a digit.

## Number helpers

Pass decimal strings for exact amounts. PHP floats may have lost precision before the chain starts. Use `toDecimal()` for exact output and `toNumber()` for a native int or float.

```php
use Sirius\Utils\Support\SiriusNumber;

$price = SiriusNumber::parseLocalized('1.234,50', 'id_ID');
$price->toCent()->value(); // 123450
$price->toCurrency('en_US', 'USD')->value(); // "$1,234.50"
$price->toDecimal(); // "1234.50"
sNumber('1.005')->round(2)->toDecimal(); // "1.01"
sNumber(1994)->toRoman()->value(); // "MCMXCIV"
sNumber('2.50')->toCurrency('en_US')->spell()->value(); // "two dollars and fifty cents"
```

Formatting keeps the underlying amount intact. Locale and currency arguments override package settings. The active app locale supplies the default locale. Currency defaults to the regional currency or the configured fallback for language-only locales.

Indonesian spellout uses `nol` for zero and `koma` for the decimal separator across ICU versions. IDR defaults to two decimal places to preserve sen across ICU versions. Pass `decimal: 0` for whole rupiah. Currency spellout supports USD and IDR in English and Indonesian. Run `php artisan vendor:publish --tag=sirius-utils-lang` to extend the translations. Missing words and amounts with more than two fractional places after rounding raise `ConversionException`.

## Date and time helpers

Use ISO dates, DateTimeInterface objects or Carbon. Explicit offsets and object timezones take priority over the Laravel timezone. Invalid dates and missing local times during daylight saving transitions raise `InvalidInputException`. Integers 1–12 represent calendar indices. Use `fromTimestamp()` for Unix seconds.

```php
use Sirius\Utils\Support\SiriusDateTime;

$date = sDateTime('2024-02-29T23:45:12+07:00');
$date->format('d/m/Y')->value(); // "29/02/2024"
$date->toCarbon()->utc()->format('H:i'); // "16:45"
SiriusDateTime::fromTimestamp(0, 'UTC')->toString(); // "1970-01-01 00:00:00"

app()->setLocale('en');
sDateTime(2)->toLongMonth()->value(); // "February"
sDateTime(6)->toShortDay()->value(); // "Sat"
SiriusDateTime::getAllMonths(format: 'MMM')[2]; // "Feb"
SiriusDateTime::getAllDays(startingDay: SiriusDateTime::START_WITH_MONDAY)[7]; // "Sunday"
```

Formatting preserves the underlying immutable date. `toCarbon()` returns an independent mutable copy. Calendar lists accept ICU patterns and an optional formatter. Weekdays keep ISO keys 1–7 and start with Sunday by default.

## Array helpers

`sortKeysBy()` and its alias `sortKeyByListOf()` select keys in the requested order. Missing and repeated keys are ignored. An empty list keeps the current array. Both helpers preserve numeric keys and null values.

```php
$row = sArray(['id' => 7, 'name' => 'Ayu', 'private' => true]);
$public = $row->sortKeysBy(['name', 'id']);
$public->toArr(); // ['name' => 'Ayu', 'id' => 7]
$public->collect()->keys()->all(); // ['name', 'id']
$public['name']; // "Ayu"
count($public); // 2
json_encode($public, JSON_THROW_ON_ERROR); // {"name":"Ayu","id":7}
$public->reset()->toArr(); // Restores all three keys.
```

Use `foreach` or request an independent generator with `getIterator()`. Missing offsets return null. On the wrapper, `isset()` checks whether the key exists, including entries with null values. Assignments, appends and removals throw `LogicException`. Use `map()` to produce an updated wrapper.

## Sirius utilities

Use the static class, the Laravel facade or `sirius()`. Distances are unrounded great-circle distances in meters. Coordinates must be finite and within latitude ±90 and longitude ±180. The radius defaults to 6,371,000 meters and must be positive and finite.

```php
use Sirius\Utils\Sirius;

round(Sirius::calculateDistanceInMeters(0, 0, 0, 1), 2); // 111194.93
Sirius::setNullIfBlank([0, '0', false, [' ', []]]); // [null, null, false, [null, null]]
sirius([0, ''])->setNullIfBlank(keepZero: true); // [0, null]
```

Blank normalization preserves keys, booleans, objects and nonblank values. Set `keepZero`, `keepEmptyArray` or `keepEmptyString` to preserve numeric zero and "0", empty arrays or whitespace and empty strings respectively.

### Country details

Set `REST_COUNTRIES_API_KEY` server-side to use [REST Countries v5](https://restcountries.com/docs/countries). Requests use bearer authentication. Avoid logging authorization headers. The helper trims and uppercases alpha-2 and alpha-3 codes, then returns the matching record from `data.objects`. Invalid codes raise `InvalidInputException`. Missing credentials, connection errors, invalid responses and service errors raise `ExternalServiceException`.

```php
use Sirius\Utils\Sirius;

$country = Sirius::getCountry('id');
$country['names']['common']; // "Indonesia"
Sirius::forgetCountry('ID'); // Removes sirius-country-ID
```

## Local development

Keep the package and documentation checkouts side by side as `sirius-utils/` and `sirius-utils-docs/`. Run `composer install` in each directory. The documentation project links the package through a Composer path repository. Keep the sibling directory available during builds and deployments.

Install the Intl, Mbstring and OpenSSL extensions. Run `composer test` in each project. The package suite runs Pint, Larastan, Rector and Pest with Orchestra Testbench. On Linux, install Aspell and its English dictionary for Peck. No API credentials or phone library are required.

## Migrating from Sirius Helpers

The package conflicts with `sirius-program/sirius-helpers` because the global helpers share names. Keep the old application available until migration is verified. Back up data and migrate encrypted fields in a controlled environment using the original keys and decoder before retiring it. Never log plaintext. Verify round trips with representative records before switching traffic. Retain the backup until the new application can read the migrated data.

The encryption and encoding helpers use versioned authenticated ciphertext and unpadded Base64URL for arbitrary bytes. Decode old URLs with the legacy mapping before re-encoding. Review call sites for immutable chains and Laravel Stringable results from toStr(). toNumber() returns a native int or float. toArr() returns a native PHP array.

## License

MIT. See [LICENSE.md](LICENSE.md).

## Laravel integration

Laravel discovers `Sirius\Utils\SiriusServiceProvider` automatically. To customize defaults, publish either resource group in the application directory.

```shell
php artisan vendor:publish --tag=sirius-utils-config
php artisan vendor:publish --tag=sirius-utils-lang
```

Edit `config/sirius-utils.php` and the published translations under `lang/vendor/sirius-utils/{language}/`. Currency unit names live in `currency.php`. Unspecified nested configuration keys use package defaults. Rebuild the application configuration cache after changing environment settings.

| Setting | Default | Environment variable |
| --- | --- | --- |
| country_code | ID | SIRIUS_UTILS_COUNTRY_CODE |
| currency_locale | null | SIRIUS_UTILS_CURRENCY_LOCALE |
| currency | null | SIRIUS_UTILS_CURRENCY |
| fallback_currency | USD | SIRIUS_UTILS_FALLBACK_CURRENCY |
| countries.api_key | null | REST_COUNTRIES_API_KEY |

Configure `countries` in the published file. Valid responses are cached under `sirius-country-{CODE}` indefinitely by default. Set `ttl` to a positive number of seconds, `store` to a Laravel cache store or `enabled` to false to bypass caching. Each attempt has a 10-second `timeout` by default. Set `retries` to 0–3 extra attempts for connection failures and HTTP 5xx errors (default 2). Registration makes no external requests.

## AI Agent Skill

The package ships `sirius-utils-development` in `resources/boost/skills/`. Laravel Boost can discover it when `sirius/utils` is a direct dependency. Choose the package and skill in `php artisan boost:install` or run `php artisan boost:update` interactively in an existing Boost project. Composer never installs files into your agent directories.

See the [AI Agent Skill guide](https://github.com/sirius-program/sirius-utils-docs#ai-agent-skill) for setup and troubleshooting. Without Boost, preview the standalone installer from your Laravel project root.

```shell
php artisan sirius-utils:skills:install --agent=codex --dry-run
php artisan sirius-utils:skills:install --agent=codex
php artisan sirius-utils:skills:status
php artisan sirius-utils:skills:update --agent=codex
php artisan sirius-utils:skills:uninstall --agent=codex --dry-run
```

Use `--agent=claude-code` for Claude Code or `--all` for both. Review conflicts before using `--force`. It backs up modified owned files under `.sirius-utils-backups/`. Keep backups private. The installer respects manual copies and Boost selections. Keep each standalone directory together with its hidden ownership manifest.

### Maintaining the skill

From the package checkout, run `composer skills:generate` after changing the public API. Review the generated sections and the surrounding examples. Run `composer skills:check` to validate the metadata, links, prompt fixtures and signatures without writing files. The package test script and CI include this check. The inventory covers public wrapper operations, input holders, global functions, the facade target and package macros. Constructors, service provider hooks, exception internals and internal implementation classes are excluded.

To evaluate agent behavior, install the skill in a disposable Laravel project. Start a fresh conversation for each prompt in `tests/Fixtures/skill-prompts.json`. Give the agent only the prompt, observe skill selection and compare the response with the expected behavior. Record the agent, prompt, observed result and limitations separately from automated checks. Never send credentials or production data.
