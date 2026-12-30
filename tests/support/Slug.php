<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use Override;
use Stringable;

use function strtolower;

/**
 * Stub value object that gives its value back only as text.
 */
final readonly class Slug implements Stringable
{
    public function __construct(private string $text) {}

    #[Override]
    public function __toString(): string
    {
        return strtolower($this->text);
    }
}
