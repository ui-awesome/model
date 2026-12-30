<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;
use Override;
use uiawesome\model\ConstraintInterface;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;

use function count;
use function is_array;
use function is_float;
use function is_int;
use function is_string;
use function mb_strlen;

/**
 * Limits a number, the characters of a text, or the items of a list.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Range implements ConstraintInterface
{
    /**
     * Creates the constraint.
     *
     * @param float|int|null $min Smallest number, or number of characters or items; `null` for no limit.
     * @param float|int|null $max Largest number, or number of characters or items; `null` for no limit.
     */
    public function __construct(
        /**
         * Smallest number, or number of characters or items; `null` for no limit.
         */
        public float|int|null $min = null,
        /**
         * Largest number, or number of characters or items; `null` for no limit.
         */
        public float|int|null $max = null,
    ) {}

    /**
     * Compares the size of the value with both limits.
     *
     * @param mixed $value Number, text or list.
     *
     * @throws InvalidValueException if the size is outside the limits, or the value has no size.
     */
    #[Override]
    public function check(mixed $value): void
    {
        [$size, $tooSmall, $tooLarge] = match (true) {
            is_array($value) => [count($value), Reason::MIN_ITEMS, Reason::MAX_ITEMS],
            is_float($value), is_int($value) => [$value, Reason::MIN_NUMBER, Reason::MAX_NUMBER],
            is_string($value) => [mb_strlen($value, 'UTF-8'), Reason::MIN_LENGTH, Reason::MAX_LENGTH],
            default => throw new InvalidValueException(Reason::INVALID->value),
        };

        if ($this->min !== null && $size < $this->min) {
            throw new InvalidValueException(
                $tooSmall->value,
                ['min' => $this->min],
            );
        }

        if ($this->max !== null && $size > $this->max) {
            throw new InvalidValueException(
                $tooLarge->value,
                ['max' => $this->max],
            );
        }
    }
}
