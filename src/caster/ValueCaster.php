<?php

declare(strict_types=1);

namespace uiawesome\model\caster;

use LogicException;
use Override;
use Stringable;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\Message;

use function array_key_exists;
use function get_object_vars;
use function is_object;

/**
 * Converts input to a value object whose constructor takes one value.
 */
final readonly class ValueCaster implements CasterInterface
{
    /**
     * Creates the caster.
     *
     * @param string $class Class of the value object.
     * @param string $parameter Name of the constructor parameter.
     * @param CasterInterface $value Caster of the constructor parameter.
     *
     * @phpstan-param class-string $class
     */
    public function __construct(
        private string $class,
        private string $parameter,
        /**
         * Caster of the constructor parameter.
         */
        public CasterInterface $value,
    ) {}

    /**
     * Creates the value object.
     *
     * @param mixed $input Value for the constructor, or the value object.
     */
    #[Override]
    public function cast(mixed $input): object
    {
        return $input instanceof $this->class
            ? $input
            : new $this->class($this->value->cast($input));
    }

    /**
     * Returns the public property with the name of the constructor parameter, or the object as text.
     *
     * @param mixed $value Value object.
     *
     * @throws LogicException if the value object has neither.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        $properties = is_object($value) ? get_object_vars($value) : [];

        return match (true) {
            array_key_exists($this->parameter, $properties) => $properties[$this->parameter],
            $value instanceof Stringable => (string) $value,
            default => throw new LogicException(
                Message::VALUE_NOT_READABLE->getMessage($this->class, $this->parameter),
            ),
        };
    }
}
