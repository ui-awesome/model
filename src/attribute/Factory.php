<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;
use Override;
use Stringable;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;

use function is_string;

/**
 * Creates a value object from text with a static method, and gives it back with `__toString()`.
 *
 * Declare it on the property, or on the class of the value object.
 *
 * Usage example:
 * ```php
 * #[\uiawesome\model\attribute\Factory([Uuid::class, 'fromString'])]
 * public Uuid $id;
 * ```
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Factory implements CasterInterface
{
    /**
     * Creates the caster.
     *
     * @param array $method Class and name of the static method that creates the value object.
     *
     * @phpstan-param array{class-string, string}&(callable(string): object) $method
     */
    public function __construct(private array $method) {}

    /**
     * Calls the static method with the text.
     *
     * @param mixed $input Text, or the value object.
     *
     * @throws InvalidValueException if the input is neither.
     */
    #[Override]
    public function cast(mixed $input): object
    {
        return match (true) {
            $input instanceof $this->method[0] => $input,
            is_string($input) => ($this->method)($input),
            default => throw new InvalidValueException(
                Reason::TEXT->value,
            ),
        };
    }

    /**
     * Returns the value object as text.
     *
     * @param mixed $value Value object.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return $value instanceof Stringable
            ? (string) $value
            : $value;
    }
}
