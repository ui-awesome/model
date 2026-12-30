<?php

declare(strict_types=1);

namespace uiawesome\model;

/**
 * Checks a value after its conversion. Declare a constraint as an attribute on a property.
 */
interface ConstraintInterface
{
    /**
     * Checks a value.
     *
     * @param mixed $value Converted value, never `null`.
     *
     * @throws exception\InvalidValueException if the value breaks the constraint.
     */
    public function check(mixed $value): void;
}
