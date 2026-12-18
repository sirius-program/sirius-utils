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

## Local development

Keep the package and documentation checkouts side by side as `sirius-utils/` and `sirius-utils-docs/`. Run `composer install` in each directory. The documentation project links the package through a Composer path repository. Keep the sibling directory available during builds and deployments.

Install the Intl, Mbstring and OpenSSL extensions. Run `composer test` in each project. The package suite runs Pint, Larastan and Pest with Orchestra Testbench. No API credentials or phone library are required. For future phone parsing support, applications can install `giggsey/libphonenumber-for-php` separately.

## Migrating from Sirius Helpers

The package conflicts with `sirius-program/sirius-helpers` because the global helpers share names. Keep the old application available until migration is verified. Back up data and migrate encrypted fields in a controlled environment using the original keys and decoder before retiring it. Never log plaintext. Do not switch production workloads until the new helpers are implemented and tested.

The planned encryption and encoding helpers will use versioned authenticated ciphertext and unpadded Base64URL for arbitrary bytes. Decode old URLs with the legacy mapping before re-encoding. Review call sites for immutable chains and Laravel Stringable results from toStr(). Native arrays from toArr() and numeric scalars from toNumber() are planned for later phases.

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
| countries.api_key | null | REST_COUNTRIES_API_KEY |

Phone, currency and country lookup settings are reserved for upcoming helpers. The default cache store and a null TTL are reserved for indefinite caching. The provider makes no external requests.
