<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use InvalidArgumentException;

use function filter_var;
use function strtolower;

use const FILTER_VALIDATE_EMAIL;

/**
 * Stub value object that checks and normalizes its text.
 */
final readonly class Email
{
    public string $value;

    public function __construct(string $value)
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(
                'Enter a valid email address.',
            );
        }

        $this->value = strtolower($value);
    }
}
