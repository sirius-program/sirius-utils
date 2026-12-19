# Configuration and optional macros

Inspect the consuming application's published values before suggesting changes. For customization, publish the needed group and review the resulting diff.

```sh
php artisan vendor:publish --tag=sirius-utils-config
php artisan vendor:publish --tag=sirius-utils-lang
```

Use `config/sirius-utils.php` and `lang/vendor/sirius-utils/{language}/currency.php`. Rebuild cached configuration and restart workers during the application's normal deployment. Avoid reading env directly in business logic.

| Key under sirius-utils | Default and purpose |
| --- | --- |
| country_code | ID via SIRIUS_UTILS_COUNTRY_CODE, for phone parsing |
| currency_locale | null via SIRIUS_UTILS_CURRENCY_LOCALE, then active app locale |
| currency | null via SIRIUS_UTILS_CURRENCY, then locale region |
| fallback_currency | USD via SIRIUS_UTILS_FALLBACK_CURRENCY for regionless locales |
| macros | false, enables the macros below when true |
| countries.api_key | REST_COUNTRIES_API_KEY, server-side only |
| countries.enabled | true, controls cache reads and writes |
| countries.store and countries.ttl | null for default store and forever, or choose a store and positive seconds |
| countries.timeout and countries.retries | 10 seconds per attempt, 2 additional attempts for connection or server failures, range 0–3 retries |

Explicit method arguments take priority. Use id_ID for Indonesian rupiah based on region. A cache miss needs a bearer token. Never include it in examples or URLs. The cache key is `sirius-country-{CODE}`.

With macros enabled, `str('Ada Byron')->toInitials()->toString()` gives "AB" and `collect([3 => null])->sirius()->toArr()` keeps key 3. Existing application macros take precedence. The standalone global helpers work regardless.

## Installed API

<!-- api:start -->

~~~text
Illuminate\Support\Collection->sirius(): Sirius\Utils\Support\SiriusArray
Illuminate\Support\Stringable->sirius(): Sirius\Utils\Support\SiriusString
Illuminate\Support\Stringable->toInitials(int $length = 2): Illuminate\Support\Stringable
~~~

<!-- api:end -->
