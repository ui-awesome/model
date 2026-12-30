<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use Attribute;
use Override;
use uiawesome\model\ConstraintInterface;
use uiawesome\model\exception\InvalidValueException;

use function is_int;

/**
 * Stub constraint of an application that only a property can have.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Even implements ConstraintInterface
{
    #[Override]
    public function check(mixed $value): void
    {
        if (!is_int($value) || $value % 2 !== 0) {
            throw new InvalidValueException(
                'Use an even number.',
            );
        }
    }
}
