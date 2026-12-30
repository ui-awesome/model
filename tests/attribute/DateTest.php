<?php

declare(strict_types=1);

namespace uiawesome\model\tests\attribute;

use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use uiawesome\model\attribute\Date;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;
use uiawesome\model\tests\provider\DateProvider;

use function date_default_timezone_get;
use function date_default_timezone_set;

/**
 * Unit tests for {@see Date}.
 *
 * {@see DateProvider} for test case data providers.
 */
final class DateTest extends TestCase
{
    /**
     * Time zone to restore after each test.
     */
    private string $timeZone = '';

    #[DataProviderExternal(DateProvider::class, 'valid')]
    public function testReadDateAndWriteItBack(string $format, mixed $input, string $date, string $output): void
    {
        $caster = new Date($format);

        $value = $caster->cast($input);

        self::assertSame(
            $date,
            $value->format('Y-m-d\TH:i:s.uP'),
            'Date must match.',
        );
        self::assertSame(
            $output,
            $caster->uncast($value),
            'Text must match.',
        );
    }

    #[DataProviderExternal(DateProvider::class, 'invalid')]
    public function testThrowInvalidValueExceptionForInvalidDate(string $format, mixed $input): void
    {
        $this->expectException(InvalidValueException::class);
        $this->expectExceptionMessage(
            Reason::DATE->value,
        );

        new Date($format)->cast($input);
    }

    #[Override]
    protected function setUp(): void
    {
        $this->timeZone = date_default_timezone_get();

        date_default_timezone_set('UTC');
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set($this->timeZone);
    }
}
