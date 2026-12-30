<?php

declare(strict_types=1);

namespace uiawesome\model\tests\provider;

use uiawesome\model\attribute\{Date, Factory};
use uiawesome\model\{CasterInterface, Mapper};
use uiawesome\model\caster\{EnumCaster, ListCaster, ObjectCaster, ScalarCaster};
use uiawesome\model\tests\support\{Address, Priority, Uuid};

/**
 * Data provider for {@see \uiawesome\model\tests\caster\CasterTest} test cases.
 */
final class CasterProvider
{
    /**
     * @phpstan-return iterable<string, array{CasterInterface}>
     */
    public static function casters(): iterable
    {
        yield 'date' => [new Date()];
        yield 'enum' => [new EnumCaster(Priority::class)];
        yield 'factory' => [new Factory([Uuid::class, 'fromString'])];
        yield 'list' => [new ListCaster(ScalarCaster::STRING)];
        yield 'object' => [new ObjectCaster(Address::class, new Mapper())];
    }
}
