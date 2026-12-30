<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub value object that relies on the error of an enum.
 */
final readonly class CurrencyCode
{
    public Currency $currency;

    public function __construct(string $code)
    {
        $this->currency = Currency::from($code);
    }
}
