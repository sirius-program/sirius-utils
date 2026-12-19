# Numbers and money

Keep exact amounts as decimal strings from the database or validated input. A float may already have lost precision. Use a dot for plain decimal strings. Use explicit locale parsing for localized input. Ambiguous grouping raises InvalidInputException. The parsed original is a normalized decimal string.

```php
use Sirius\Utils\Support\SiriusNumber;
$price = SiriusNumber::parseLocalized('1.234,50', 'id_ID');
$price->toDecimal(); // "1234.50"
$price->toCent()->value(); // 123450
$price->format('en_US')->value(); // "1,234.50"
sNumber('1.005')->round(2)->toDecimal(); // "1.01"
sNumber(-1.25)->ceil()->value(); // -1.0
sNumber(1994)->toRoman()->value(); // "MCMXCIV"
```

Use `toDecimal()` for exact output. Native `toNumber()` and `toFloat()` may lose precision. `toInt()` truncates toward zero. Rounding uses HALF_UP and supports negative precision. Ceiling goes toward positive infinity and floor toward negative infinity. Roman numerals require integers 1–3999. Cents always use factor 100 and fractional cents round HALF_UP. Check the currency scale before choosing that convention.

```php
// In an Eloquent model using Illuminate\Database\Eloquent\Casts\Attribute
protected function price(): Attribute
{
    return Attribute::make(
        get: fn ($value, $attributes) => sNumber($attributes['price_cents'])->fromCent()->toDecimal(),
        set: fn ($value) => ['price_cents' => sNumber($value)->toCent()->value()],
    );
}
```

Use `toCurrency` for display. IDR defaults to two decimals across ICU versions. Pass `decimal: 0` for whole rupiah. Other currencies default to Intl precision. `spell` on that wrapper uses its currency and display precision. Plain Indonesian spellout uses nol and koma. English and Indonesian currency words cover USD and IDR. Unsupported translations or more than two significant fractional places after rounding raise ConversionException. See [configuration](configuration.md).

```php
// In a JsonResource::toArray method
$amount = sNumber('2.50')->toCurrency('en_US', 'USD');
return [
    'amount' => $amount->toDecimal(), // "2.50"
    'words' => $amount->spell()->toString(), // "two dollars and fifty cents"
];
```

## Installed API

<!-- api:start -->

~~~text
SiriusNumber->ceil(int $decimal = 0): self
SiriusNumber->floor(int $decimal = 0): self
SiriusNumber->format(?string $locale = null, ?int $decimal = null): self
SiriusNumber->fromCent(): self
SiriusNumber->round(int $decimal = 0): self
SiriusNumber->spell(?string $locale = null): self
SiriusNumber->toCent(): self
SiriusNumber->toCurrency(?string $locale = null, ?string $currency = null, ?int $decimal = null): self
SiriusNumber->toDecimal(): string
SiriusNumber->toFloat(): self
SiriusNumber->toInt(): self
SiriusNumber->toNumber(): int|float
SiriusNumber->toRoman(): self
SiriusNumber->value(): string|int|float
SiriusNumber::parseLocalized(string $data, ?string $locale = null): self
~~~

<!-- api:end -->
