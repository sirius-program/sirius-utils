<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Sirius\Utils\Exceptions\ExternalServiceException;
use Sirius\Utils\Exceptions\InvalidInputException;

/** @internal */
final readonly class CountryLookup
{
    private string $code;

    private string $field;

    public function __construct(string $countryCode)
    {
        $this->code = strtoupper(trim($countryCode));
        if (!preg_match('/^[A-Z]{2,3}$/D', $this->code)) {
            throw new InvalidInputException('Expected a two- or three-letter country code.');
        }

        $this->field = 'alpha_' . strlen($this->code);
    }

    /** @return array<string, mixed> */
    public function get(): array
    {
        if (!config('sirius-utils.countries.enabled')) {
            return $this->request();
        }

        $cache = $this->cache();
        $key = $this->cacheKey();
        $cached = $cache->get($key);
        if ($this->matches($cached)) {
            return $cached;
        }

        $ttl = config('sirius-utils.countries.ttl');
        if ($ttl !== null && (!is_int($ttl) || $ttl < 1)) {
            throw new InvalidInputException('Country cache TTL must be null or a positive number of seconds.');
        }

        $country = $this->request();
        if ($ttl === null) {
            $cache->forever($key, $country);
        } else {
            $cache->put($key, $country, $ttl);
        }

        return $country;
    }

    public function forget(): bool
    {
        return $this->cache()->forget($this->cacheKey());
    }

    private function cacheKey(): string
    {
        return 'sirius-country-' . $this->code;
    }

    private function cache(): Repository
    {
        $store = config('sirius-utils.countries.store');
        if ($store !== null && !is_string($store)) {
            throw new InvalidInputException('Expected a cache store name or null.');
        }

        return Cache::store($store);
    }

    /** @return array<string, mixed> */
    private function request(): array
    {
        $token = config('sirius-utils.countries.api_key');
        if (!is_string($token) || trim($token) === '' || preg_match('/[\r\n]/', $token)) {
            throw new ExternalServiceException('Configure a valid REST Countries API key.');
        }

        $timeout = config('sirius-utils.countries.timeout');
        $retries = config('sirius-utils.countries.retries');
        if (!is_int($timeout) || $timeout < 1 || !is_int($retries) || $retries < 0 || $retries > 3) {
            throw new InvalidInputException('Use a positive timeout in seconds and zero to three retries.');
        }

        try {
            $response = Http::acceptJson()
                ->withToken(trim($token))
                ->withoutRedirecting()
                ->timeout($timeout)
                ->retry($retries + 1, 100, static fn (?\Throwable $error): bool => $error instanceof ConnectionException
                    || ($error instanceof RequestException && $error->response->serverError()), throw: false)
                ->get("https://api.restcountries.com/countries/v5/codes.{$this->field}/{$this->code}");
        } catch (ConnectionException) {
            throw new ExternalServiceException('REST Countries connection failed.');
        }

        if (!$response->successful()) {
            $message = match ($response->status()) {
                401, 403 => 'REST Countries authentication failed.',
                404      => 'Country not found.',
                429      => 'REST Countries rate limit reached.',
                default  => 'REST Countries request failed.',
            };

            throw new ExternalServiceException($message, $response->status());
        }

        $records = $response->json('data.objects');
        if ($records === []) {
            throw new ExternalServiceException('Country not found.', 404);
        }

        if (!is_array($records) || count($records) !== 1 || !$this->matches($records[0] ?? null)) {
            throw new ExternalServiceException('Invalid REST Countries response.');
        }

        return $records[0];
    }

    /** @phpstan-assert-if-true array<string, mixed> $record */
    private function matches(mixed $record): bool
    {
        return is_array($record)
            && is_array($record['codes'] ?? null)
            && ($record['codes'][$this->field] ?? null) === $this->code
            && is_array($record['names'] ?? null)
            && is_string($record['names']['common'] ?? null)
            && trim($record['names']['common']) !== '';
    }
}
