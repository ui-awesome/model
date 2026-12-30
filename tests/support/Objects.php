<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use Countable;
use DateTimeImmutable;
use DateTimeInterface;
use uiawesome\model\attribute\{Factory, ListOf};

/**
 * Stub object with one property for each way to create an object.
 */
final readonly class Objects
{
    /**
     * @param list<Priority> $priorities
     */
    public function __construct(
        public Address|null $address = null,
        public CurrencyCode|null $code = null,
        public DateTimeInterface|null $date = null,
        public Email|null $email = null,
        public DateTimeImmutable|null $exact = null,
        public Countable|null $interface = null,
        public Legacy|null $legacy = null,
        public Money|null $money = null,
        public Nickname|null $nickname = null,
        public self|null $parent = null,
        #[ListOf(Priority::class)]
        public array $priorities = [],
        public Priority|null $priority = null,
        public Quantity|null $quantity = null,
        public Secret|null $secret = null,
        public Shelf|null $shelf = null,
        public Slug|null $slug = null,
        #[Factory([Uuid::class, 'fromString'])]
        public Uuid|null $uuid = null,
        public Uuid|null $uuidOfClass = null,
        public Failure|null $failure = null,
    ) {}
}
