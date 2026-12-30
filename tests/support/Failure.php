<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use RuntimeException;

/**
 * Stub value object whose constructor fails for a reason that the input did not cause.
 */
final readonly class Failure
{
    public function __construct(public string $text)
    {
        throw new RuntimeException(
            "Service is down for '{$text}'.",
        );
    }
}
