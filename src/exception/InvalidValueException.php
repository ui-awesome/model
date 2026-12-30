<?php

declare(strict_types=1);

namespace uiawesome\model\exception;

use InvalidArgumentException;

/**
 * Rejects a value with a message that a translator can translate.
 */
final class InvalidValueException extends InvalidArgumentException
{
    /**
     * Creates the exception.
     *
     * @param string $message Message, also the key for a translator. Names in braces are parameters.
     * @param array $parameters Parameters of the message, indexed by name.
     *
     * @phpstan-param array<string, float|int|string> $parameters
     */
    public function __construct(
        string $message,
        /**
         * Parameters of the message, indexed by name.
         *
         * @phpstan-var array<string, float|int|string>
         */
        public readonly array $parameters = [],
    ) {
        parent::__construct($message);
    }
}
