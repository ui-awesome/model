<?php

declare(strict_types=1);

namespace uiawesome\model\tests\attribute;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use uiawesome\model\attribute\Range;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;
use uiawesome\model\tests\provider\RangeProvider;

/**
 * Unit tests for {@see Range}.
 *
 * {@see RangeProvider} for test case data providers.
 */
final class RangeTest extends TestCase
{
    #[DataProviderExternal(RangeProvider::class, 'valid')]
    public function testAcceptValueInsideTheLimits(Range $range, mixed $value): void
    {
        $this->expectNotToPerformAssertions();

        $range->check($value);
    }

    /**
     * @param array<string, float|int> $parameters
     */
    #[DataProviderExternal(RangeProvider::class, 'invalid')]
    public function testRejectValueOutsideTheLimits(
        Range $range,
        mixed $value,
        Reason $reason,
        array $parameters,
    ): void {
        try {
            $range->check($value);
            self::fail(
                'Value must be rejected.',
            );
        } catch (InvalidValueException $exception) {
            self::assertSame(
                $reason->value,
                $exception->getMessage(),
                'Message must fit the type.',
            );
            self::assertSame(
                $parameters,
                $exception->parameters,
                'Parameter must be the limit.',
            );
        }
    }
}
