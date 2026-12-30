<?php

declare(strict_types=1);

namespace uiawesome\model\form;

use uiawesome\model\ConstraintInterface;

/**
 * Holds everything that the markup of one field needs, with its texts already translated.
 *
 * {@see Form::field()} creates it from a class. A framework with its own form models can create it from them.
 */
final readonly class Field
{
    /**
     * Creates the field.
     *
     * @param string $name Value of the `name` attribute, such as `Order[address][city]`.
     * @param string $label Text that names the field.
     * @param string $hint Help for the person who fills in the field.
     * @param string $placeholder Example of a value.
     * @param InputType $type Kind of control that the type of the property suggests.
     * @param bool $required Whether the field needs a value.
     * @param bool $multiple Whether the value is a list.
     * @param array $options Labels of the options of a choice, indexed by value.
     * @param array $constraints Constraints of the value.
     * @param string|null $step Value of the `step` attribute: `any` for a number with decimals, `1` for a time with
     * seconds, or `null` where the default of HTML fits, as for a whole number.
     * @param mixed $value Value as the person typed it, or the initial value.
     * @param array $errors Reasons why the value, or an item of its list, is not valid.
     * @param bool $valid Whether the form was submitted with a valid value.
     *
     * @phpstan-param array<int|string, string> $options
     * @phpstan-param list<ConstraintInterface> $constraints
     * @phpstan-param list<string> $errors
     */
    public function __construct(
        /**
         * Value of the `name` attribute, such as `Order[address][city]`.
         */
        public string $name,
        /**
         * Text that names the field.
         */
        public string $label = '',
        /**
         * Help for the person who fills in the field.
         */
        public string $hint = '',
        /**
         * Example of a value.
         */
        public string $placeholder = '',
        /**
         * Kind of control that the type of the property suggests.
         */
        public InputType $type = InputType::TEXT,
        /**
         * Whether the field needs a value.
         */
        public bool $required = false,
        /**
         * Whether the value is a list.
         */
        public bool $multiple = false,
        /**
         * Labels of the options of a choice, indexed by value.
         *
         * @phpstan-var array<int|string, string>
         */
        public array $options = [],
        /**
         * Constraints of the value.
         *
         * @phpstan-var list<ConstraintInterface>
         */
        public array $constraints = [],
        /**
         * Value of the `step` attribute, or `null` for the default of HTML.
         */
        public string|null $step = null,
        /**
         * Value as the person typed it, or the initial value.
         */
        public mixed $value = null,
        /**
         * Reasons why the value, or an item of its list, is not valid.
         *
         * @phpstan-var list<string>
         */
        public array $errors = [],
        /**
         * Whether the form was submitted with a valid value.
         */
        public bool $valid = false,
    ) {}
}
