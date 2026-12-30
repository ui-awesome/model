<?php

declare(strict_types=1);

namespace uiawesome\model\tests\caster;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use uiawesome\model\tests\provider\CasterProvider;
use uiawesome\model\{CasterInterface, Mapper};

/**
 * Unit tests for the casters outside the mapper.
 */
final class CasterTest extends TestCase
{
    #[DataProviderExternal(CasterProvider::class, 'casters')]
    public function testValueOfAnotherTypeStays(CasterInterface $caster): void
    {
        self::assertSame(
            'raw',
            $caster->uncast('raw'),
            'Value must not change.',
        );
    }
}
