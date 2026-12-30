<?php

declare(strict_types=1);

namespace uiawesome\model\caster;

use Override;
use Stringable;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;

use function filter_var;
use function is_array;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;

use const FILTER_NULL_ON_FAILURE;
use const FILTER_VALIDATE_BOOL;

/**
 * Converts text of a request to the types of PHP, without losing data. Each value is the name of the type.
 */
enum ScalarCaster: string implements CasterInterface
{
    /**
     * Accepts an array and keeps its items.
     */
    case ARRAY = 'array';

    /**
     * Accepts `true`, `false`, `1`, `0`, `yes`, `no`, `on` and `off`.
     */
    case BOOLEAN = 'bool';

    /**
     * Accepts a finite number.
     */
    case FLOAT = 'float';

    /**
     * Accepts a whole number in the range of `int`.
     */
    case INTEGER = 'int';

    /**
     * Accepts any input.
     */
    case MIXED = 'mixed';

    /**
     * Accepts text, numbers and objects that convert to text.
     */
    case STRING = 'string';

    /**
     * Converts input to the type.
     *
     * @throws InvalidValueException if the conversion is not possible or would lose data.
     */
    #[Override]
    public function cast(mixed $input): mixed
    {
        return match ($this) {
            self::ARRAY => is_array($input) ? $input : throw new InvalidValueException(Reason::LIST->value),
            self::BOOLEAN => filter_var($input, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)
                ?? throw new InvalidValueException(Reason::BOOLEAN->value),
            self::FLOAT => is_numeric($input) && is_finite((float) $input)
                ? (float) $input
                : throw new InvalidValueException(Reason::NUMBER->value),
            self::INTEGER => is_numeric($input) && is_int(+$input)
                ? +$input
                : throw new InvalidValueException(Reason::INTEGER->value),
            self::MIXED => $input,
            self::STRING => is_string($input) || is_int($input) || is_float($input) || $input instanceof Stringable
                ? (string) $input
                : throw new InvalidValueException(Reason::TEXT->value),
        };
    }

    /**
     * Returns the value, which is already valid input.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return $value;
    }
}
