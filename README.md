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

Indonesian spellout uses `nol` for zero and `koma` for the decimal separator across ICU versions. Currency amounts use major and minor units. Currency spellout supports USD and IDR in English and Indonesian. Run `php artisan vendor:publish --tag=sirius-utils-lang` to extend the translations. Missing words and amounts with more than two fractional places after rounding raise `ConversionException`.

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

## Local development

Keep the package and documentation checkouts side by side as `sirius-utils/` and `sirius-utils-docs/`. Run `composer install` in each directory. The documentation project links the package through a Composer path repository. Keep the sibling directory available during builds and deployments.

Install the Intl, Mbstring and OpenSSL extensions. Run `composer test` in each project. The package suite runs Pint, Larastan and Pest with Orchestra Testbench. No API credentials or phone library are required.

## Migrating from Sirius Helpers

The package conflicts with `sirius-program/sirius-helpers` because the global helpers share names. Keep the old application available until migration is verified. Back up data and migrate encrypted fields in a controlled environment using the original keys and decoder before retiring it. Never log plaintext. Do not switch production workloads until the new helpers are implemented and tested.

The encryption and encoding helpers use versioned authenticated ciphertext and unpadded Base64URL for arbitrary bytes. Decode old URLs with the legacy mapping before re-encoding. Review call sites for immutable chains and Laravel Stringable results from toStr(). toNumber() returns a native int or float. toArr() returns a native PHP array.

## License

MIT. See [LICENSE.md](LICENSE.md).

## Laravel integration

Laravel discovers `Sirius\Utils\SiriusServiceProvider` automatically. To customize defaults, publish either resource group in the application directory.

```shell
php artisan vendor:publish --tag=sirius-utils-config
php artisan vendor:publish --tag=sirius-utils-lang
```

Edit `config/sirius-utils.php` and `lang/vendor/sirius-utils/{locale}/messages.php`. Unspecified nested configuration keys use package defaults. Rebuild the application configuration cache after changing environment settings.

| Setting | Default | Environment variable |
| --- | --- | --- |
| country_code | ID | SIRIUS_UTILS_COUNTRY_CODE |
| currency_locale | null | SIRIUS_UTILS_CURRENCY_LOCALE |
| currency | null | SIRIUS_UTILS_CURRENCY |
| fallback_currency | USD | SIRIUS_UTILS_FALLBACK_CURRENCY |
| countries.api_key | null | REST_COUNTRIES_API_KEY |

Country lookup settings are reserved for a future helper. The default cache store and a null TTL are reserved for indefinite caching. The provider makes no external requests.
