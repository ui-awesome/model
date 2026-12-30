<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub object with the ways to declare that a value can be absent.
 */
final readonly class Values
{
    public function __construct(
        public string $required,
        public string|null $nullable,
        public string $optional = 'default',
        public string|null $both = 'default',
    ) {}
}
