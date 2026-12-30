<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\{Key, Label, ListOf, Range, Trim};

use function count;
use function strtoupper;

/**
 * Stub object with every kind of property: value objects, enums, nested objects, lists, dates and hooks.
 */
final class Order
{
    public int $lines {
        get => count($this->items);
    }

    #[Trim]
    public string $reference = 'none' {
        set => strtoupper($value);
    }

    /**
     * @param list<LineItem> $items
     * @param list<string> $tags
     */
    public function __construct(
        #[Label('Email address', hint: 'We send the receipt here.', placeholder: 'name@example.com')]
        public readonly Email $email,
        public readonly Address $address,
        public readonly Priority $priority,
        public readonly Period $period,
        #[MoneyCaster(Currency::EUR)]
        public readonly Money $tip,
        #[ListOf(LineItem::class)]
        #[Range(min: 1)]
        public readonly array $items,
        #[ListOf('string')]
        public readonly array $tags = [],
        #[Key('vat-number')]
        public readonly string|null $vatNumber = null,
    ) {}
}
