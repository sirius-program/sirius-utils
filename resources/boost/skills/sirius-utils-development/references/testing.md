# Test the application's contract

Use the existing test runner and boot Laravel for locale, cache and facade behavior. Include a successful case, invalid input and a check that the source remains unchanged.

```php
it('rounds fractional cents once', function () {
    $amount = sNumber('1.005');
    expect($amount->toCent()->value())->toBe(101)
        ->and($amount->toDecimal())->toBe('1.005');
});
```

Inside a Laravel PHPUnit test case, isolate cache and prevent real network requests.

```php
use Illuminate\Support\Facades\Http;
use Sirius\Utils\Sirius;

public function test_country_name(): void
{
    Http::preventStrayRequests();
    config(['sirius-utils.countries.enabled' => false, 'sirius-utils.countries.api_key' => 'test-only']);
    $record = ['codes' => ['alpha_2' => 'ID'], 'names' => ['common' => 'Indonesia']];
    Http::fake(['https://api.restcountries.com/countries/v5/codes.alpha_2/ID' =>
        Http::response(['data' => ['objects' => [$record]]])]);
    $this->assertSame('Indonesia', Sirius::getCountry('ID')['names']['common']);
    Http::assertSentCount(1);
}
```

For cache tests choose an isolated array store, assert request counts before and after invalidation, then exercise errors. Test optional phone functionality only with its dependency installed and verify the missing-dependency path separately.
