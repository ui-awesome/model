<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use Attribute;
use Override;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\InvalidValueException;

use function is_string;
use function number_format;
use function preg_match;
use function round;

/**
 * Stub caster that reads an amount as text.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class MoneyCaster implements CasterInterface
{
    public function __construct(private Currency $currency) {}

    #[Override]
    public function cast(mixed $input): Money
    {
        if (!is_string($input) || preg_match('/^\d+(\.\d\d?)?$/D', $input) !== 1) {
            throw new InvalidValueException(
                'Enter an amount in {currency}.',
                ['currency' => $this->currency->name],
            );
        }

        return new Money((int) round((float) $input * 100), $this->currency);
    }

    #[Override]
    public function uncast(mixed $value): string|null
    {
        return $value instanceof Money
            ? number_format($value->cents / 100, 2, '.', '')
            : null;
    }
}
