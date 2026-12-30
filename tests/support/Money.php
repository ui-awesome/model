<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub value object with two values.
 */
final readonly class Money
{
    public function __construct(public int $cents, public Currency $currency) {}
}
