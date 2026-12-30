<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub object with one property for each type of PHP that input can give.
 */
final readonly class Scalars
{
    /**
     * @param array<array-key, mixed> $array
     */
    public function __construct(
        public array $array = [],
        public bool $bool = false,
        public float $float = 0.0,
        public int $int = 0,
        public mixed $mixed = null,
        public string $string = '',
    ) {}
}
