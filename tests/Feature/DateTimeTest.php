<?php

declare(strict_types=1);

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Sirius\Utils\Exceptions\InvalidInputException;
use Sirius\Utils\Support\SiriusDateTime;

it('uses the app timezone unless an input specifies its own', function (): void {
    config(['app.timezone' => 'Asia/Jakarta']);
    $source = Carbon::parse('2024-02-29 13:00', 'Europe/Paris');
    $date = sDateTime($source);
    $source->addDay();

    expect(sDateTime()->value()->timezoneName)->toBe('Asia/Jakarta')
        ->and(sDateTime('2024-02-29')->value()->timezoneName)->toBe('Asia/Jakarta')
        ->and(sDateTime('2024-02-29T23:59:59.123456Z')->value()->format('u P'))->toBe('123456 +00:00')
        ->and(sDateTime('2024-02-29T12:00-03:30')->value()->format('P'))->toBe('-03:30')
        ->and($date->value())->toBeInstanceOf(CarbonImmutable::class)
        ->and($date->value()->format('Y-m-d e'))->toBe('2024-02-29 Europe/Paris');
});

it('distinguishes Unix seconds from calendar indices and resets the original instant', function (): void {
    config(['app.timezone' => 'Asia/Jakarta']);
    $date = SiriusDateTime::fromTimestamp(1, 'UTC');

    expect(sDateTime(1)->value())->toBe(1)
        ->and($date->getOriginal())->toBe(1)
        ->and($date->map(fn ($d) => $d->addDay())->reset()->toString())->toBe('1970-01-01 00:00:01')
        ->and(SiriusDateTime::fromTimestamp(0)->toString())->toBe('1970-01-01 07:00:00')
        ->and(SiriusDateTime::fromTimestamp(-1, new DateTimeZone('UTC'))->toString())->toBe('1969-12-31 23:59:59')
        ->and(fn (): SiriusDateTime => SiriusDateTime::fromTimestamp(0, 'Invalid/Zone'))->toThrow(InvalidInputException::class);
});

it('rejects invalid dates, nonexistent local times and implicit timestamps', function (mixed $data): void {
    config(['app.timezone' => 'America/New_York']);
    expect(fn (): SiriusDateTime => sDateTime($data))->toThrow(InvalidInputException::class);
})->with(['2023-02-29', '2024-04-31', '2024-03-10 02:30', '2024-01-01 24:00', 1700000000, '1700000000', 0, 13]);

it('keeps the exact date behind formatted strings and returns independent Carbon copies', function (): void {
    $input = '2024-02-29T23:45:12.123456+07:00';
    $date = sDateTime($input);
    $display = $date->format('d/m/Y');
    $copy = $display->toCarbon();

    expect($copy)->toBeInstanceOf(Carbon::class)
        ->and($copy->utc()->format('H:i:s.u'))->toBe('16:45:12.123456')
        ->and($display->toCarbon()->format('P'))->toBe('+07:00')
        ->and($display->getOriginal())->toBe($input)
        ->and($display->value())->toBe('29/02/2024')
        ->and((string) $display->toStr())->toBe('29/02/2024')
        ->and($display->format()->value())->toBe('2024-02-29 23:45:12')
        ->and($display->asDateTime()->value())->toEqual($date->value())
        ->and($date->value())->toBeInstanceOf(CarbonImmutable::class)
        ->and(fn (): SiriusDateTime => sDateTime(2)->format())->toThrow(InvalidInputException::class)
        ->and(fn (): Carbon => sDateTime(2)->toCarbon())->toThrow(InvalidInputException::class);
});

it('converts instants across daylight saving boundaries', function (int $instant, string $expected): void {
    expect(SiriusDateTime::fromTimestamp($instant, 'America/New_York')->format('H:i P')->value())->toBe($expected);
})->with([
    [1710053999, '01:59 -05:00'],
    [1710054000, '03:00 -04:00'],
    [1730611800, '01:30 -04:00'],
    [1730615400, '01:30 -05:00'],
]);

it('resolves localized labels at call time without losing the local date', function (): void {
    $date = sDateTime('2024-01-01T00:30:00+14:00');
    app()->setLocale('en');

    $month = $date->toLongMonth();
    expect($month->value())->toBe('January')
        ->and($month->toShortMonth()->value())->toBe('Jan')
        ->and($month->toLongDay()->value())->toBe('Monday')
        ->and($date->toShortDay()->toString())->toBe('Mon')
        ->and($month->toCarbon()->format('Y-m-d'))->toBe('2024-01-01')
        ->and(sDateTime(2)->toLongMonth()->value())->toBe('February')
        ->and(sDateTime(6)->toLongDay()->value())->toBe('Saturday')
        ->and(sDateTime(7)->toShortDay()->value())->toBe('Sun');

    app()->setLocale('id_ID');
    expect($month->toLongDay()->value())->toBe('Senin')
        ->and($month->value())->toBe('January')
        ->and(sDateTime(12)->toLongMonth()->value())->toBe('Desember')
        ->and(sDateTime(12)->toShortMonth()->value())->toBe('Des')
        ->and(sDateTime(6)->toShortDay()->value())->toBe('Sab')
        ->and(sDateTime(7)->toLongDay()->value())->toBe('Minggu');
});

it('rejects invalid calendar indices', function (): void {
    expect(fn (): SiriusDateTime => sDateTime(8)->toLongDay())->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusDateTime => sDateTime(12)->toShortDay())->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusDateTime => sDateTime(13)->toLongMonth())->toThrow(InvalidInputException::class)
        ->and(fn (): SiriusDateTime => sDateTime(0)->toShortMonth())->toThrow(InvalidInputException::class);
});

it('builds localized calendar lists at runtime with ICU patterns', function (): void {
    app()->setLocale('en');
    $months = SiriusDateTime::getAllMonths();
    expect($months)->toHaveCount(12)
        ->and($months[1])->toBe('January')
        ->and($months[12])->toBe('December')
        ->and(SiriusDateTime::getAllDays()[7])->toBe('Sunday')
        ->and(SiriusDateTime::getAllMonths(format: 'MMM')[2])->toBe('Feb')
        ->and(SiriusDateTime::getAllDays(format: 'EEE')[1])->toBe('Mon');

    app()->setLocale('id');
    expect(SiriusDateTime::getAllMonths()[2])->toBe('Februari')
        ->and(SiriusDateTime::getAllDays()[1])->toBe('Senin')
        ->and(fn (): array => SiriusDateTime::getAllDays(format: ''))->toThrow(InvalidInputException::class);
});

it('preserves calendar keys and caller formatter state in either week order', function (): void {
    app()->setLocale('en');
    $formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::FULL, IntlDateFormatter::NONE, 'Pacific/Kiritimati');
    $formatter->setPattern('yyyy-MM-dd');
    $months = SiriusDateTime::getAllMonths($formatter, 'MM MMMM');
    $days = SiriusDateTime::getAllDays($formatter, 'EEE');
    $monday = SiriusDateTime::getAllDays($formatter, 'EEE', SiriusDateTime::START_WITH_MONDAY);

    expect(array_keys($months))->toBe(range(1, 12))
        ->and($months[2])->toBe('02 Februari')
        ->and(array_keys($days))->toBe([7, 1, 2, 3, 4, 5, 6])
        ->and($days[7])->toBe('Min')
        ->and(array_keys($monday))->toBe(range(1, 7))
        ->and($monday[1])->toBe('Sen')
        ->and($days)->toEqual($monday)
        ->and($formatter->getPattern())->toBe('yyyy-MM-dd')
        ->and($formatter->getTimeZoneId())->toBe('Pacific/Kiritimati')
        ->and(fn (): array => SiriusDateTime::getAllDays(startingDay: 2))->toThrow(InvalidInputException::class);
});
