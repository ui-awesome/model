<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\support;

use InvalidArgumentException;

use function str_contains;

/**
 * Value object of the orders that the benchmarks map.
 */
final readonly class Email
{
    /**
     * Creates the value object.
     *
     * @throws InvalidArgumentException if the text has no at sign.
     */
    public function __construct(
        /**
         * Address.
         */
        public string $value,
    ) {
        if (!str_contains($value, '@')) {
            throw new InvalidArgumentException(
                'Enter a valid email address.',
            );
        }
    }
}
