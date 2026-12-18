<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateInvalidTimeZoneException;
use DateTimeInterface;
use DateTimeZone;
use IntlDateFormatter;
use Sirius\Utils\Exceptions\InvalidInputException;

/** @extends Value<CarbonImmutable|int|string> */
final readonly class SiriusDateTime extends Value
{
    public const int START_WITH_SUNDAY = 7;

    public const int START_WITH_MONDAY = 1;

    private CarbonImmutable|int $initial;

    /** @param CarbonImmutable|int $current */
    protected function __construct(mixed $original, mixed $current, CarbonImmutable|int|null $initial = null, private ?string $display = null)
    {
        parent::__construct($original, $current);
        $this->initial = $initial ?? $current;
    }

    public static function now(): self
    {
        return self::make(CarbonImmutable::now(self::timezone()));
    }

    public static function fromTimestamp(int $timestamp, DateTimeZone|string|null $timezone = null): self
    {
        return new self($timestamp, CarbonImmutable::createFromTimestamp($timestamp, self::timezone($timezone)));
    }

    private static function timezone(DateTimeZone|string|null $zone = null): DateTimeZone
    {
        $zone ??= config('app.timezone', 'UTC');
        if ($zone instanceof DateTimeZone) {
            return $zone;
        }

        if (!is_string($zone) || $zone === '') {
            throw new InvalidInputException('Expected a timezone name.');
        }

        try {
            return new DateTimeZone($zone);
        } catch (DateInvalidTimeZoneException $exception) {
            throw new InvalidInputException('Unknown timezone.', previous: $exception);
        }
    }

    protected function withValue(mixed $value): static
    {
        return new self($this->getOriginal(), self::normalize($value), $this->initial);
    }

    public function reset(): static
    {
        return new self($this->getOriginal(), $this->initial);
    }

    public function value(): CarbonImmutable|int|string
    {
        return $this->display ?? parent::value();
    }

    private function date(): CarbonImmutable
    {
        $date = parent::value();
        if (!$date instanceof CarbonImmutable) {
            throw new InvalidInputException('A calendar index does not identify a full date.');
        }

        return $date;
    }

    private function present(string $display): self
    {
        $current = parent::value();

        return new self($this->getOriginal(), is_int($current) ? $current : $this->date(), $this->initial, $display);
    }

    public function format(string $format = 'Y-m-d H:i:s'): self
    {
        return $this->present($this->date()->format($format));
    }

    public function toCarbon(): Carbon
    {
        return $this->date()->toMutable();
    }

    public function toLongMonth(): self
    {
        return $this->monthLabel('MMMM');
    }

    public function toShortMonth(): self
    {
        return $this->monthLabel('MMM');
    }

    private function monthLabel(string $pattern): self
    {
        $value = parent::value();
        $month = is_int($value) ? $value : $this->date()->month;

        return $this->present((new CalendarLabels($pattern))->month($month));
    }

    public function toLongDay(): self
    {
        return $this->dayLabel('EEEE');
    }

    public function toShortDay(): self
    {
        return $this->dayLabel('EEE');
    }

    private function dayLabel(string $pattern): self
    {
        $value = parent::value();
        $day = is_int($value) ? $value : $this->date()->dayOfWeekIso;

        return $this->present((new CalendarLabels($pattern))->day($day));
    }

    /** @return array<int, string> */
    public static function getAllMonths(?IntlDateFormatter $formatter = null, string $format = 'MMMM'): array
    {
        $labels = new CalendarLabels($format, $formatter);

        $months = [];
        foreach (range(1, 12) as $month) {
            $months[$month] = $labels->month($month);
        }

        return $months;
    }

    /** @return array<int, string> */
    public static function getAllDays(
        ?IntlDateFormatter $formatter = null,
        string $format = 'EEEE',
        int $startingDay = self::START_WITH_SUNDAY,
    ): array {
        $order = match ($startingDay) {
            self::START_WITH_SUNDAY => [7, 1, 2, 3, 4, 5, 6],
            self::START_WITH_MONDAY => range(1, 7),
            default                 => throw new InvalidInputException('Start the week on Sunday or Monday.'),
        };

        $labels = new CalendarLabels($format, $formatter);

        $days = [];
        foreach ($order as $day) {
            $days[$day] = $labels->day($day);
        }

        return $days;
    }

    protected static function normalize(mixed $data): CarbonImmutable|int
    {
        if ($data instanceof DateTimeInterface) {
            return CarbonImmutable::instance($data);
        }

        if (is_int($data) && $data >= 1 && $data <= 12) {
            return $data;
        }

        if (is_string($data) && preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)?)?$/D', $data)) {
            $parts = date_parse($data);
            if ($parts['error_count'] === 0 && $parts['warning_count'] === 0) {
                $date = CarbonImmutable::parse($data, $parts['is_localtime'] ? null : self::timezone());
                // PHP shifts nonexistent wall times forward during daylight saving gaps.
                if (str_starts_with(str_replace('T', ' ', $data), $date->format(strlen($data) === 10 ? 'Y-m-d' : 'Y-m-d H:i'))) {
                    return $date;
                }
            }
        }

        throw new InvalidInputException('Expected an ISO date, DateTimeInterface or calendar index from 1 to 12.');
    }
}
