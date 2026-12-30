<?php

declare(strict_types=1);

namespace uiawesome\model\benchmarks\support;

/**
 * Enum of the orders that the benchmarks map.
 */
enum Status: string
{
    /**
     * Order without payment.
     */
    case OPEN = 'open';
    /**
     * Order with payment.
     */
    case PAID = 'paid';
}
