<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub value object that wraps a number with decimals.
 */
final readonly class Ratio
{
    public function __construct(public float $value) {}
}
