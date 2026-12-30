<?php

declare(strict_types=1);

namespace uiawesome\model\tests\caster;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use uiawesome\model\attribute\{Date, Factory};
use uiawesome\model\{CasterInterface, Mapper};
use uiawesome\model\caster\{EnumCaster, ListCaster, ObjectCaster, ScalarCaster};
use uiawesome\model\tests\support\{Address, Priority, Uuid};

/**
 * Unit tests for the casters outside the mapper.
 */
final class CasterTest extends TestCase
{
    #[TestWith([new Date()])]
    #[TestWith([new EnumCaster(Priority::class)])]
    #[TestWith([new Factory([Uuid::class, 'fromString'])])]
    #[TestWith([new ListCaster(ScalarCaster::STRING)])]
    #[TestWith([new ObjectCaster(Address::class, new Mapper())])]
    public function testValueOfAnotherTypeStays(CasterInterface $caster): void
    {
        self::assertSame(
            'raw',
            $caster->uncast('raw'),
            'Value must not change.',
        );
    }
}
