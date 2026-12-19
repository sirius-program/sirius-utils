# Getting started

Run `composer show sirius/utils` in the consumer. Check the locked package and its local source if unsure. PHP 8.3–8.5, Laravel 12 or 13, Intl, Mbstring and OpenSSL are supported. Composer discovers the service provider. No Boost installation, phone library or API token is necessary to use the core helpers.

```php
use Sirius\Utils\Sirius;
use Sirius\Utils\Facades\Sirius as Utils;
use Sirius\Utils\Support\SiriusString;

$source = sString('Ada Lovelace');
$initials = $source->toInitials();
$initials->toString(); // "AL"
$source->value(); // "Ada Lovelace"
$initials->toStr()->lower()->toString(); // "al"
SiriusString::make('Ada')->toString(); // "Ada"
Utils::array(['id' => 4])->toArr(); // ['id' => 4]
Sirius::number('1.20')->toDecimal(); // "1.20"
sirius('12.50')->string()->asNumber()->toCent()->value(); // 1250
sirius(7)->number(0)->value(); // 0
```

Use `sString`, `sNumber`, `sDateTime` and `sArray` by default. A method argument overrides a bound value, including explicit null. With no input the factories use empty text, zero, now and an empty array respectively. Only the string factory accepts explicit null. Call `make` on the concrete wrapper. The shared Value class is abstract.

Transformations return new wrappers. `getOriginal()` returns the initial input and `reset()` restores it. `map()` receives the underlying value even after formatting. `value()` may be display text. A cast or `toString()` yields PHP text, `toStr()` yields Laravel Stringable. Cross-type conversions start a new chain and validate the converted input. See [exceptions](exceptions.md) for error handling.

## Installed API

<!-- api:start -->

~~~text
Input->array(mixed $data = null): Sirius\Utils\Support\SiriusArray
Input->calculateDistanceInMeters(float $latitudeFrom, float $longitudeFrom, float $latitudeTo, float $longitudeTo, float $earthRadius = 6371000.0): float
Input->dateTime(mixed $data = null): Sirius\Utils\Support\SiriusDateTime
Input->forgetCountry(string $countryCode): bool
Input->getCountry(string $countryCode): array
Input->number(mixed $data = null): Sirius\Utils\Support\SiriusNumber
Input->setNullIfBlank(mixed $data = Sirius\Utils\Support\InputSource::Bound, bool $keepZero = false, bool $keepEmptyArray = false, bool $keepEmptyString = false): mixed
Input->string(mixed $data = null): Sirius\Utils\Support\SiriusString
Sirius::array(mixed $data = []): Sirius\Utils\Support\SiriusArray
Sirius::dateTime(mixed $data = null): Sirius\Utils\Support\SiriusDateTime
Sirius::number(mixed $data = 0): Sirius\Utils\Support\SiriusNumber
Sirius::string(mixed $data = ''): Sirius\Utils\Support\SiriusString
Value->__debugInfo(): array
Value->__toString(): string
Value->asArray(): Sirius\Utils\Support\SiriusArray
Value->asDateTime(): Sirius\Utils\Support\SiriusDateTime
Value->asNumber(): Sirius\Utils\Support\SiriusNumber
Value->asString(): Sirius\Utils\Support\SiriusString
Value->dd(): never
Value->dump(): static
Value->getOriginal(): mixed
Value->map(callable $transform): static
Value->reset(): static
Value->toStr(): Illuminate\Support\Stringable
Value->toString(): string
Value->value(): mixed
Value::make(mixed $data): static
sArray(mixed $data = []): Sirius\Utils\Support\SiriusArray
sDateTime(mixed $data = null): Sirius\Utils\Support\SiriusDateTime
sNumber(mixed $data = 0): Sirius\Utils\Support\SiriusNumber
sString(mixed $data = ''): Sirius\Utils\Support\SiriusString
sirius(mixed $data = null): Sirius\Utils\Input
~~~

<!-- api:end -->
