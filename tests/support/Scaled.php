<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\Range;

/**
 * Stub class with a hook that reads a property declared after its own.
 */
final class Scaled
{
    #[Range(min: 1)]
    public int $amount = 1 {
        get => $this->amount * $this->factor;
        set(int|string $value) => (int) $value;
    }

    public int $factor = 0;
}
