<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\support;

use DateTimeImmutable;
use uiawesome\model\attribute\{Date, Label, ListOf};

/**
 * Object that the benchmarks map: a value object, an enum, a date and a list of nested objects.
 */
final readonly class Order
{
    /**
     * Creates the order.
     *
     * @phpstan-param list<Line> $lines
     */
    public function __construct(
        /**
         * Address of the customer.
         */
        #[Label('Email address', hint: 'We send the receipt here.', placeholder: 'name@example.com')]
        public Email $email,
        /**
         * Day of delivery.
         */
        #[Date('Y-m-d')]
        public DateTimeImmutable $delivery,
        /**
         * Items.
         *
         * @phpstan-var list<Line>
         */
        #[ListOf(Line::class)]
        public array $lines,
        /**
         * Status.
         */
        public Status $status = Status::OPEN,
    ) {}
}
