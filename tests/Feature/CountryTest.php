<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Sirius\Utils\Exceptions\ExternalServiceException;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Facades\Sirius as Facade;
use Sirius\Utils\Sirius;

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['cache.default' => 'array', 'sirius-utils.countries.api_key' => 'test-only-token']);
    $this->country = ['names' => ['common' => 'Indonesia'], 'codes' => ['alpha_2' => 'ID', 'alpha_3' => 'IDN'], 'region' => 'Asia'];
    $this->payload = ['data' => ['objects' => [$this->country]]];
});

it('authenticates exact v5 lookups and returns the matching record', function (string $input, string $path): void {
    $url = 'https://api.restcountries.com/countries/v5/' . $path;
    Http::fake([$url => Http::response($this->payload)]);
    expect(Facade::getCountry($input))->toBe($this->country);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === $url
        && $request->hasHeader('Authorization', 'Bearer test-only-token')
        && $request->hasHeader('Accept', 'application/json'));
})->with([[' id ', 'codes.alpha_2/ID'], ['idN', 'codes.alpha_3/IDN']]);

it('rejects invalid country identifiers before network access', function (string $code): void {
    Http::fake();
    expect(fn (): array => Sirius::getCountry($code))->toThrow(InvalidInputException::class);
    Http::assertNothingSent();
})->with(['', 'X', 'abcd', '123', 'a/b', 'ïd', 'US?']);

it('requires credentials before a request', function (): void {
    config(['sirius-utils.countries.api_key' => ' ']);
    Http::fake();

    expect(fn (): array => Sirius::getCountry('ID'))->toThrow(ExternalServiceException::class, 'API key');
    Http::assertNothingSent();
});

it('caches indefinitely by normalized code and forgets a single entry', function (): void {
    Http::fake(['*' => Http::response($this->payload)]);
    expect(Sirius::getCountry('id'))->toBe($this->country);

    $this->travel(5)->years();
    expect(Cache::get('sirius-country-ID'))->toBe($this->country)
        ->and(sirius()->getCountry(' ID '))->toBe($this->country)
        ->and(Sirius::getCountry('idn'))->toBe($this->country)
        ->and(Facade::forgetCountry('id'))->toBeTrue()
        ->and(Cache::has('sirius-country-ID'))->toBeFalse()
        ->and(Cache::has('sirius-country-IDN'))->toBeTrue()
        ->and(Sirius::getCountry('ID'))->toBe($this->country);

    Http::assertSentCount(3);
});

it('honors the selected store and expiry in seconds', function (): void {
    config([
        'cache.stores.countries'       => ['driver' => 'array'],
        'sirius-utils.countries.store' => 'countries',
        'sirius-utils.countries.ttl'   => 60,
    ]);

    Http::fake(['*' => Http::response($this->payload)]);
    Sirius::getCountry('id');

    expect(Cache::has('sirius-country-ID'))->toBeFalse()
        ->and(Cache::store('countries')->get('sirius-country-ID'))->toBe($this->country);

    $this->travel(59)->seconds();
    Sirius::getCountry('id');
    Http::assertSentCount(1);

    $this->travel(2)->seconds();
    Sirius::getCountry('id');
    Http::assertSentCount(2);

    expect(sirius()->forgetCountry('ID'))->toBeTrue();
});

it('bypasses cache reads and writes while disabled', function (): void {
    config(['sirius-utils.countries.enabled' => false]);
    Cache::forever('sirius-country-ID', $this->country + ['old' => true]);
    Http::fake(['*' => Http::response($this->payload)]);

    expect(Sirius::getCountry('ID'))->toBe($this->country)
        ->and(Sirius::getCountry('ID'))->toBe($this->country)
        ->and(Cache::get('sirius-country-ID'))->toHaveKey('old');

    Http::assertSentCount(2);
});

it('replaces invalid cached data and serves valid hits without requesting credentials', function (): void {
    Cache::forever('sirius-country-ID', ['error' => 'bad data']);
    Http::fake(['*' => Http::response($this->payload)]);
    expect(Sirius::getCountry('ID'))->toBe($this->country);

    config(['sirius-utils.countries.api_key' => null]);
    expect(Sirius::getCountry('ID'))->toBe($this->country);

    Http::assertSentCount(1);
});

it('retries temporary errors and applies the configured timeout', function (): void {
    config(['sirius-utils.countries.timeout' => 4, 'sirius-utils.countries.retries' => 1]);
    $sequence = Http::sequence()->pushStatus(503)->push($this->payload);

    Http::fake(function (Request $request, array $options) use ($sequence) {
        expect($options['timeout'])->toBe(4)
            ->and($options['allow_redirects'])->toBeFalse();

        return $sequence($request);
    });

    expect(Sirius::getCountry('ID'))->toBe($this->country);
    Http::assertSentCount(2);
});

it('keeps failures out of cache and does not expose response details', function (int $status, int $attempts): void {
    Http::fake(['*' => Http::response(['message' => 'test-only-token'], $status)]);

    try {
        Sirius::getCountry('ID');
        $this->fail('Expected the country lookup to fail.');
    } catch (ExternalServiceException $error) {
        expect($error->getCode())->toBe($status)
            ->and($error->getMessage())->not->toContain('test-only-token')
            ->and($error->getPrevious())->toBeNull();
    }

    Http::assertSentCount($attempts);
    expect(Cache::has('sirius-country-ID'))->toBeFalse();
})->with([[301, 1], [401, 1], [403, 1], [404, 1], [429, 1], [503, 3]]);

it('retries timeouts only up to the configured limit', function (): void {
    $attempts = 0;

    Http::fake(function () use (&$attempts): never {
        $attempts++;
        throw new ConnectionException('Timeout test-only-token');
    });

    expect(fn (): array => Sirius::getCountry('ID'))->toThrow(ExternalServiceException::class, 'REST Countries connection failed.')
        ->and($attempts)->toBe(3)
        ->and(Cache::has('sirius-country-ID'))->toBeFalse();
});

it('rejects empty, malformed or mismatched responses and can recover', function (mixed $bad): void {
    Http::fakeSequence()->push($bad)->push($this->payload);

    expect(fn (): array => Sirius::getCountry('ID'))->toThrow(ExternalServiceException::class)
        ->and(Cache::has('sirius-country-ID'))->toBeFalse()
        ->and(Sirius::getCountry('ID'))->toBe($this->country);

    Http::assertSentCount(2);
})->with([
    ['{bad json'],
    [['error' => 'unexpected']],
    [['data' => ['objects' => []]]],
    [['data' => ['objects' => ['invalid']]]],
    [['data' => ['objects' => [['codes' => ['alpha_2' => 'US'], 'names' => ['common' => 'USA']]]]]],
    [['data' => ['objects' => [['codes' => ['alpha_2' => 'ID'], 'names' => ['common' => ' ']]]]]],
    [['data' => ['objects' => [['codes' => ['alpha_2' => 'ID'], 'names' => 'wrong']]]]],
    [['data' => ['objects' => [['codes' => ['alpha_2' => 'ID'], 'names' => ['common' => 'Indonesia']], []]]]],
]);

it('rejects invalid country settings without making requests', function (string $key, mixed $value): void {
    config(['sirius-utils.countries.' . $key => $value]);
    Http::fake();

    expect(fn (): array => Sirius::getCountry('ID'))->toThrow(InvalidInputException::class);
    Http::assertNothingSent();
})->with([['retries', 4], ['retries', -1], ['timeout', 0], ['ttl', -1], ['store', false]]);
