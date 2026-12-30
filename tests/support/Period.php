<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use DateTimeImmutable;
use uiawesome\model\attribute\Date;
use uiawesome\model\exception\InvalidValueException;

/**
 * Stub object whose constructor compares two values.
 */
final readonly class Period
{
    public function __construct(
        #[Date('Y-m-d')]
        public DateTimeImmutable $start,
        #[Date('Y-m-d')]
        public DateTimeImmutable $end,
    ) {
        if ($end < $start) {
            throw new InvalidValueException(
                'The end must be after {start}.',
                ['start' => $start->format('Y-m-d')],
            );
        }
    }
}
