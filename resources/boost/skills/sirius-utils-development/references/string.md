# Text, encoding and phone numbers

Use initials for labels. Whitespace separates words. The default takes two uppercase initials, zero takes all and a negative length is invalid. Empty input yields an empty string.

```php
// Inside a Livewire component after validating the name
$this->badge = sString($this->name)->toInitials(0)->toString();
// Inside an Eloquent model with Illuminate\Database\Eloquent\Casts\Attribute
protected function initials(): Attribute
{
    return Attribute::make(get: fn () => sString($this->name)->toInitials()->toString());
}
```

In a Blade template, escape text normally.

```blade
<span>{{ sString($user->name)->toInitials()->toString() }}</span>
```

`urlSafe()` encodes arbitrary bytes as unpadded Base64URL. `urlUnsafe()` requires canonical input. Use `Str::slug` for human-readable slugs. Encoding alone offers no confidentiality. For reversible secrets use authenticated AES-256-CBC with a configured 32-byte Laravel app key. The optional salt is matching context for encryption and decryption. Each encryption already generates random salt and IV. Never use this to store passwords. Keep plaintext, keys and the original wrapper out of logs.

```php
sString('Hello!')->urlSafe()->value(); // "SGVsbG8h"
$token = sString($privateText)->aesEncrypt('profile')->toString();
$plain = sString($token)->aesDecrypt('profile')->toString();
```

`isPhoneNumberFragment()` requires at least one digit and permits spaces, +, -, and parentheses. It cannot establish validity. Check `composer show giggsey/libphonenumber-for-php` before full parsing. If missing, explain `composer require giggsey/libphonenumber-for-php` and obtain authorization before installing. Both formatters validate the full number. The region is an ISO alpha-2 code with a [configurable default](configuration.md). A plus-prefixed input carries its own calling code. National formatting follows the country and may omit a leading zero. The digit-only method drops extensions.

```php
$phone = sString('081234567890');
$phone->toPhoneNumber(countryCode: 'ID')->value(); // "+62 812-3456-7890"
$phone->sanitizePhoneNumber(false, 'ID')->value(); // "6281234567890"
$phone->sanitizePhoneNumber(true, 'ID')->value(); // "081234567890"
```

## Installed API

<!-- api:start -->

~~~text
SiriusString->aesDecrypt(?string $salt = null): self
SiriusString->aesEncrypt(?string $salt = null): self
SiriusString->isPhoneNumberFragment(): bool
SiriusString->sanitizePhoneNumber(bool $zeroPrefix = false, ?string $countryCode = null): self
SiriusString->toInitials(int $length = 2): self
SiriusString->toPhoneNumber(bool $zeroPrefix = false, ?string $countryCode = null): self
SiriusString->urlSafe(): self
SiriusString->urlUnsafe(): self
~~~

<!-- api:end -->
