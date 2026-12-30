<?php

declare(strict_types=1);

namespace uiawesome\model\tests\provider;

use DateTime;
use DateTimeImmutable;

/**
 * Data provider for {@see \uiawesome\model\tests\attribute\DateTest} test cases.
 */
final class DateProvider
{
    /**
     * @phpstan-return iterable<string, array{string, mixed}>
     */
    public static function invalid(): iterable
    {
        yield 'date that does not exist' => [
            '',
            '2026-02-30',
        ];
        yield 'date that does not exist in a format' => [
            'd/m/Y',
            '30/02/2026',
        ];
        yield 'date with other text' => [
            '',
            '2026-03-01 or later',
        ];
        yield 'list' => [
            '',
            ['2026-03-01'],
        ];
        yield 'other format' => [
            'd/m/Y',
            '2026-03-01',
        ];
        yield 'seconds for a format without them' => [
            'H:i',
            '10:20:30',
        ];
        yield 'relative date' => [
            '',
            'tomorrow',
        ];
        yield 'time that does not exist' => [
            '',
            '2026-03-01T25:00',
        ];
    }

    /**
     * @phpstan-return iterable<string, array{string, mixed, string, string}>
     */
    public static function valid(): iterable
    {
        yield 'date' => [
            '',
            '2026-03-01',
            '2026-03-01T00:00:00.000000+00:00',
            '2026-03-01T00:00:00+00:00',
        ];
        yield 'date and time' => [
            '',
            '2026-03-01T10:20',
            '2026-03-01T10:20:00.000000+00:00',
            '2026-03-01T10:20:00+00:00',
        ];
        yield 'date and time with a fraction' => [
            '',
            '2026-03-01T10:20:30.123456+02:00',
            '2026-03-01T10:20:30.123456+02:00',
            '2026-03-01T10:20:30.123456+02:00',
        ];
        yield 'date and time with offset' => [
            '',
            '2026-03-01T10:20:30Z',
            '2026-03-01T10:20:30.000000+00:00',
            '2026-03-01T10:20:30+00:00',
        ];
        yield 'date and time on the minute for a format with seconds' => [
            'Y-m-d\TH:i:s',
            '2026-03-01T10:20',
            '2026-03-01T10:20:00.000000+00:00',
            '2026-03-01T10:20:00',
        ];
        yield 'date and time with the seconds of its format' => [
            'Y-m-d\TH:i:s',
            '2026-03-01T10:20:30',
            '2026-03-01T10:20:30.000000+00:00',
            '2026-03-01T10:20:30',
        ];
        yield 'date and time with seconds' => [
            '',
            '2026-03-01T10:20:30',
            '2026-03-01T10:20:30.000000+00:00',
            '2026-03-01T10:20:30+00:00',
        ];
        yield 'date in a format' => [
            'd/m/Y',
            '01/03/2026',
            '2026-03-01T00:00:00.000000+00:00',
            '01/03/2026',
        ];
        yield 'mutable date' => [
            'Y-m-d',
            new DateTime('2026-03-01T10:20:30+00:00'),
            '2026-03-01T10:20:30.000000+00:00',
            '2026-03-01',
        ];
        yield 'object' => [
            'Y-m-d',
            new DateTimeImmutable('2026-03-01T00:00:00+00:00'),
            '2026-03-01T00:00:00.000000+00:00',
            '2026-03-01',
        ];
        yield 'time' => [
            'H:i',
            '10:20',
            '1970-01-01T10:20:00.000000+00:00',
            '10:20',
        ];
    }
}
