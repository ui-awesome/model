<?php

declare(strict_types=1);

namespace uiawesome\model\caster;

use Override;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\{InvalidValueException, MappingException};
use uiawesome\model\{Mapper, Reason};

use function is_array;
use function is_object;

/**
 * Converts an array of fields to a nested object.
 */
final readonly class ObjectCaster implements CasterInterface
{
    /**
     * Creates the caster.
     *
     * @param string $class Class of the nested object.
     * @param Mapper $mapper Mapper that creates the nested object.
     *
     * @phpstan-param class-string $class
     */
    public function __construct(
        /**
         * Class of the nested object.
         *
         * @phpstan-var class-string
         */
        public string $class,
        private Mapper $mapper,
    ) {}

    /**
     * Creates the nested object.
     *
     * @param mixed $input Fields of the object, or the object.
     *
     * @throws InvalidValueException if the input is neither an array nor the object.
     * @throws MappingException if a field is not valid.
     */
    #[Override]
    public function cast(mixed $input): object
    {
        return match (true) {
            is_array($input) => $this->mapper->map($this->class, $input),
            $input instanceof $this->class => $input,
            default => throw new InvalidValueException(
                Reason::GROUP->value,
            ),
        };
    }

    /**
     * Converts the nested object to an array of fields.
     *
     * @param mixed $value Nested object.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return is_object($value)
            ? $this->mapper->toArray($value)
            : $value;
    }
}
