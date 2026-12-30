<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use DomainException;

/**
 * Stub value object that wraps a number and rejects without a message.
 */
final readonly class Quantity
{
    public function __construct(public int $units)
    {
        if ($units < 1) {
            throw new DomainException();
        }
    }
}
