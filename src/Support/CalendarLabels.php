<?php

declare(strict_types=1);

namespace Sirius\Utils\Support;

use DateTimeImmutable;
use IntlDateFormatter;
use Sirius\Utils\Exceptions\InvalidInputException;

/** @internal */
final readonly class CalendarLabels
{
    private IntlDateFormatter $formatter;

    private DateTimeImmutable $anchor;

    public function __construct(string $pattern, ?IntlDateFormatter $formatter = null)
    {
        $this->formatter = $formatter instanceof IntlDateFormatter
            ? clone $formatter
            : new IntlDateFormatter(app()->getLocale(), IntlDateFormatter::FULL, IntlDateFormatter::NONE, 'UTC');

        if ($pattern === '' || !$this->formatter->setPattern($pattern)) {
            throw new InvalidInputException('Expected a non-empty ICU date pattern.');
        }

        // January 1, 2024 was a Monday. Anchor at noon in the formatter's own timezone.
        $zone = $this->formatter->getTimeZone();
        if ($zone === false) {
            throw new InvalidInputException('Invalid calendar timezone.');
        }

        $this->anchor = new DateTimeImmutable('2024-01-01 12:00:00', $zone->toDateTimeZone());
    }

    public function month(int $month): string
    {
        return $this->label($this->anchor->setDate(2024, $month, 1));
    }

    public function day(int $day): string
    {
        if ($day < 1 || $day > 7) {
            throw new InvalidInputException('Expected an ISO weekday from 1 to 7.');
        }

        return $this->label($this->anchor->setDate(2024, 1, $day));
    }

    private function label(DateTimeImmutable $date): string
    {
        $text = $this->formatter->format($date);
        if ($text === false || $text === '') {
            throw new InvalidInputException('Could not format the calendar label.');
        }

        return $text;
    }
}
