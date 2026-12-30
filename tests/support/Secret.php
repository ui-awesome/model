<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub value object that never gives its value back.
 */
final readonly class Secret
{
    public function __construct(private string $text) {}

    public function matches(string $text): bool
    {
        return $this->text === $text;
    }
}
