<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\Label;

/**
 * Stub enum with number values and labels.
 */
enum Priority: int
{
    #[Label('Can wait')]
    case LOW = 1;
    case VERY_HIGH = 10;
}
