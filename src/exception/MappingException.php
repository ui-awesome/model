<?php

declare(strict_types=1);

namespace uiawesome\model\exception;

use InvalidArgumentException;
use uiawesome\model\Violation;

use function array_map;
use function implode;

/**
 * Reports every reason why input cannot become an object.
 */
final class MappingException extends InvalidArgumentException
{
    /**
     * Creates the exception.
     *
     * @param array $violations Reasons, one for each property that is not valid.
     *
     * @phpstan-param list<Violation> $violations
     */
    public function __construct(
        /**
         * Reasons, one for each property that is not valid.
         *
         * @phpstan-var list<Violation>
         */
        public readonly array $violations,
    ) {
        parent::__construct(
            implode(
                "\n",
                array_map(static fn(Violation $item): string => "{$item->path}: {$item}", $violations),
            ),
        );
    }
}
