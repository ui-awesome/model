<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\{ListOf, Range};

/**
 * Stub object whose constructor takes one list, and two constraints on another value.
 */
final class Basket
{
    #[Even]
    #[Range(min: 1)]
    public int $people = 2;

    /**
     * @param list<int> $numbers
     */
    public function __construct(#[ListOf('int'), Range(max: 3)] public readonly array $numbers = [], #[Even] public readonly int $size = 2) {}
}
