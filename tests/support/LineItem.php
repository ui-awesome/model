<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\Range;

/**
 * Stub item of a list.
 */
final readonly class LineItem
{
    public function __construct(
        public string $sku,
        #[Range(min: 1, max: 99)]
        public int $quantity = 1,
    ) {}
}
