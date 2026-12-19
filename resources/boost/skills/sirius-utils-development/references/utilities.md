# Utility methods

```php
use Sirius\Utils\Sirius;
// In a distance service, pass validated latitude and longitude in degrees.
round(Sirius::calculateDistanceInMeters(0, 0, 0, 1), 2); // 111194.93
Sirius::setNullIfBlank([0, false, '', [[], 2]]); // [null, false, null, [null, 2]]
sirius(['0', ' '])->setNullIfBlank(keepZero: true); // ['0', null]
```

Distance uses the Haversine formula and returns unrounded meters, not road distance. Supply finite coordinates within ±90 and ±180 and a positive radius. Blank normalization walks nested arrays and preserves keys, booleans and objects. Zero includes integer and float zero and the exact string "0". Whitespace is blank. Choose preservation flags for fields where empty values carry business meaning.

```php
// In a Form Request, normalize only selected fields before validation.
protected function prepareForValidation(): void
{
    $this->merge(\Sirius\Utils\Sirius::setNullIfBlank(
        $this->only(['quantity', 'notes']),
        keepZero: true,
    ));
}
```

For REST Countries v5, check [configuration](configuration.md). Codes are trimmed and uppercased. ID and IDN have separate cache keys. Avoid repeated network calls in loops or accessors. Handle ExternalServiceException separately from a malformed input. Use [HTTP fakes](testing.md) in tests.

```php
use Sirius\Utils\Sirius;
// Inside a controller after validating the ISO code
$record = Sirius::getCountry('id');
return response()->json(['name' => $record['names']['common']]); // {"name":"Indonesia"}
```

Use `Sirius::forgetCountry('ID')` to invalidate one entry when requested.

## Installed API

<!-- api:start -->

~~~text
Sirius::calculateDistanceInMeters(float $latitudeFrom, float $longitudeFrom, float $latitudeTo, float $longitudeTo, float $earthRadius = 6371000.0): float
Sirius::forgetCountry(string $countryCode): bool
Sirius::getCountry(string $countryCode): array
Sirius::setNullIfBlank(mixed $data, bool $keepZero = false, bool $keepEmptyArray = false, bool $keepEmptyString = false): mixed
~~~

<!-- api:end -->
