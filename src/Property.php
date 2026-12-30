<?php

declare(strict_types=1);

namespace uiawesome\model;

use PHPForge\Helper\WordCaseConverter;
use ReflectionParameter;
use ReflectionProperty;
use uiawesome\model\attribute\Label;

/**
 * Describes one property of a class: how it is read from input, written back and presented in a form.
 */
final readonly class Property
{
    /**
     * Help for the person who fills in the field.
     */
    public string $hint;
    /**
     * Label: the text of its {@see Label}, or the name of the property in words.
     */
    public string $label;
    /**
     * Example of a value.
     */
    public string $placeholder;
    /**
     * Whether the input must have a value: the property accepts no `null` and has no default.
     */
    public bool $required;
    /**
     * Property to assign after the constructor, or `null` when the constructor receives the value.
     */
    public ReflectionProperty|null $target;

    /**
     * Creates the description.
     *
     * @param ReflectionParameter|ReflectionProperty $source Constructor parameter that receives the value, or the
     * property when the constructor does not take it.
     * @param string $key Input key.
     * @param Label $label Texts that present the property.
     * @param CasterInterface|null $input Caster from input, or `null` for a property that input cannot set.
     * @param array $hookTypes Types that a `set` hook accepts as they are, when it accepts more than the property.
     * @param CasterInterface|null $output Caster back to input, or `null` for a property that cannot be read.
     * @param bool $nullable Whether the property accepts `null`.
     * @param bool $optional Whether the property has a default, or is virtual and needs no value.
     * @param bool $sensitive Whether the parameter has the attribute `SensitiveParameter` of PHP.
     * @param bool $trim Whether whitespace around the input is removed.
     * @param array $constraints Constraints of the converted value.
     *
     * @phpstan-param array<string> $hookTypes
     * @phpstan-param list<ConstraintInterface> $constraints
     */
    public function __construct(
        private ReflectionParameter|ReflectionProperty $source,
        /**
         * Input key.
         */
        public string $key,
        Label $label,
        /**
         * Caster from input, or `null` for a property that input cannot set.
         */
        public CasterInterface|null $input,
        /**
         * Types that a `set` hook accepts as they are, when it accepts more than the property.
         *
         * @phpstan-var array<string>
         */
        public array $hookTypes,
        /**
         * Caster back to input, or `null` for a property that cannot be read.
         */
        public CasterInterface|null $output,
        /**
         * Whether the property accepts `null`.
         */
        public bool $nullable,
        /**
         * Whether the property has a default, or is virtual and needs no value.
         */
        public bool $optional,
        /**
         * Whether the parameter has the attribute `SensitiveParameter` of PHP.
         */
        public bool $sensitive,
        /**
         * Whether whitespace around the input is removed.
         */
        public bool $trim,
        /**
         * Constraints of the converted value.
         *
         * @phpstan-var list<ConstraintInterface>
         */
        public array $constraints,
    ) {
        $this->hint = $label->hint;
        $this->label = $label->text ?? WordCaseConverter::toTitleWords($source->getName());
        $this->placeholder = $label->placeholder;
        $this->required = !$nullable && !$optional;
        $this->target = $source instanceof ReflectionProperty ? $source : null;
    }

    /**
     * Returns the default of the property as input, or `null` without a default.
     */
    public function default(): mixed
    {
        // A virtual property is optional and has no default.
        $hasDefault = $this->source instanceof ReflectionProperty
            ? $this->source->hasDefaultValue()
            : $this->optional;
        $default = $hasDefault ? $this->source->getDefaultValue() : null;

        return $default === null
            ? null
            : $this->input?->uncast($default);
    }
}
