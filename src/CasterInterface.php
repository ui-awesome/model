<?php

declare(strict_types=1);

namespace uiawesome\model;

/**
 * Converts between the input of a value and the value.
 *
 * Declare a caster as an attribute on a property or on the class of the value, or register it by class in
 * {@see Mapper}. The mapper never passes `null` or an empty string: both mean that the input has no value.
 */
interface CasterInterface
{
    /**
     * Converts input to the value.
     *
     * @param mixed $input Input, or a value that is already converted.
     *
     * @throws exception\InvalidValueException if the input is not valid.
     *
     * @return mixed Value.
     */
    public function cast(mixed $input): mixed;

    /**
     * Converts a value back to its input.
     *
     * @param mixed $value Value that {@see cast()} can return.
     *
     * @return mixed Input that gives the same value.
     */
    public function uncast(mixed $value): mixed;
}
