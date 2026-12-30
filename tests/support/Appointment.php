<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use ArrayAccess;
use DateTimeImmutable;
use uiawesome\model\attribute\{Date, Factory, ListOf};

/**
 * Stub object with one property for each kind of control.
 */
final readonly class Appointment
{
    /**
     * @param ArrayAccess<string, mixed>|null $file
     * @param list<Priority> $priorities
     */
    public function __construct(
        public bool $checkbox = false,
        #[Date('Y-m-d')]
        public DateTimeImmutable|null $date = null,
        #[Date('Y-m-d\TH:i')]
        public DateTimeImmutable|null $dateTime = null,
        #[Date('Y-m-d\TH:i:s')]
        public DateTimeImmutable|null $dateTimeWithSeconds = null,
        public ArrayAccess|null $file = null,
        public float $float = 0.0,
        public Address|null $group = null,
        public DateTimeImmutable|null $instant = null,
        public int $integer = 0,
        #[Date('Y-m')]
        public DateTimeImmutable|null $month = null,
        public Quantity|null $numberInValueObject = null,
        #[ListOf(Priority::class)]
        public array $priorities = [],
        public Ratio|null $ratioInValueObject = null,
        public Priority|null $select = null,
        public string $text = '',
        #[Factory([Uuid::class, 'fromString'])]
        public Uuid|null $textInFactory = null,
        #[Date('H:i')]
        public DateTimeImmutable|null $time = null,
        #[Date('H:i:s')]
        public DateTimeImmutable|null $timeWithSeconds = null,
    ) {}
}
