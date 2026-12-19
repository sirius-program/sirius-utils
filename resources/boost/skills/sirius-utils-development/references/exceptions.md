# Exceptions and diagnostics

Import exceptions from `Sirius\Utils\Exceptions`. Translate errors at the appropriate application boundary.

| Exception | Response |
| --- | --- |
| InvalidInputException | Check the input, region, index, date or settings. Return a validation message only for user input errors. |
| ConversionException | Check unsupported conversions, JSON, numeric range or missing currency words. Preserve exact input for a safe retry. |
| MissingDependencyException | Explain the optional phone dependency before changing Composer dependencies. |
| EncryptionException | Verify key configuration and context privately. Do not disclose stored values or retry with guessed keys. |
| ExternalServiceException | Check the status code. Distinguish missing records, rate limits, rejected credentials and unavailable services. Avoid logging request headers. |

```php
use Sirius\Utils\Exceptions\InvalidInputException;
try {
    $label = sDateTime($input)->format('Y-m-d')->value();
} catch (InvalidInputException $error) {
    $label = null; // Only if an absent label is acceptable.
}
```

`dump()` returns the wrapper, `dd()` terminates execution. Both show metadata only. Never dump `value()` or `getOriginal()` for sensitive data.
