<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\support;

use uiawesome\model\attribute\{Label, Range};

/**
 * Item of the orders that the benchmarks map.
 */
final readonly class Line
{
    /**
     * Creates the item.
     */
    public function __construct(
        /**
         * Product code.
         */
        #[Label('Product', hint: 'Code of the catalog.', placeholder: 'A-1')]
        public string $sku,
        /**
         * Number of units.
         */
        #[Range(min: 1, max: 99)]
        public int $quantity = 1,
        /**
         * Price of a unit.
         */
        public float $price = 0.0,
        /**
         * Whether the item is a gift.
         */
        public bool $gift = false,
    ) {}
}
