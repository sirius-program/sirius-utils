# Dates and calendar labels

Use ISO dates or DateTimeInterface objects. The input timezone wins, otherwise the app timezone applies. Impossible dates and local daylight-saving gaps fail validation. For an ambiguous repeated hour provide an explicit offset. Use integer Unix seconds with the explicit timestamp factory.

```php
use Sirius\Utils\Support\SiriusDateTime;
$date = sDateTime('2024-02-29T23:45:12+07:00');
$date->format('d/m/Y')->toString(); // "29/02/2024"
$date->toCarbon()->utc()->format('H:i'); // "16:45" on an independent mutable copy
SiriusDateTime::fromTimestamp(0, 'UTC')->toString(); // "1970-01-01 00:00:00"
```

Calendar indices are months 1–12 or ISO weekdays 1–7. They cannot supply a full date. Month and weekday names follow the current app locale. Lists preserve numeric keys. The default week starts on Sunday (key 7). Use ICU patterns in lists and PHP patterns in `format()`. A custom IntlDateFormatter is cloned.

```php
use Sirius\Utils\Support\SiriusDateTime;
// With the application's locale set to en
sDateTime(2)->toLongMonth()->value(); // "February"
sDateTime(6)->toShortDay()->value(); // "Sat"
SiriusDateTime::getAllMonths(format: 'MMM')[2]; // "Feb"
$days = SiriusDateTime::getAllDays(startingDay: SiriusDateTime::START_WITH_MONDAY);
$days[7]; // "Sunday"
```

## Installed API

<!-- api:start -->

~~~text
SiriusDateTime->format(string $format = 'Y-m-d H:i:s'): self
SiriusDateTime->reset(): static
SiriusDateTime->toCarbon(): Carbon\Carbon
SiriusDateTime->toLongDay(): self
SiriusDateTime->toLongMonth(): self
SiriusDateTime->toShortDay(): self
SiriusDateTime->toShortMonth(): self
SiriusDateTime->value(): Carbon\CarbonImmutable|string|int
SiriusDateTime::fromTimestamp(int $timestamp, DateTimeZone|string|null $timezone = null): self
SiriusDateTime::getAllDays(?IntlDateFormatter $formatter = null, string $format = 'EEEE', int $startingDay = self::START_WITH_SUNDAY): array
SiriusDateTime::getAllMonths(?IntlDateFormatter $formatter = null, string $format = 'MMMM'): array
SiriusDateTime::now(): self
~~~

<!-- api:end -->
