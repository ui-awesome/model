<?php

declare(strict_types=1);

namespace uiawesome\model\caster;

use Override;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;

/**
 * Accepts only objects of a class, such as an uploaded file, because input cannot create them.
 */
final readonly class InstanceCaster implements CasterInterface
{
    /**
     * Creates the caster.
     *
     * @param string $class Class or interface of the objects.
     *
     * @phpstan-param class-string $class
     */
    public function __construct(private string $class) {}

    /**
     * Returns the object.
     *
     * @param mixed $input Object of the class.
     *
     * @throws InvalidValueException if the input is anything else.
     */
    #[Override]
    public function cast(mixed $input): object
    {
        return $input instanceof $this->class
            ? $input
            : throw new InvalidValueException(
                Reason::INVALID->value,
            );
    }

    /**
     * Returns the object, because it has no other input.
     *
     * @param mixed $value Object of the class.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return $value;
    }
}
