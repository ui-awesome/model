<?php

declare(strict_types=1);

namespace uiawesome\model\form;

use Closure;
use PHPForge\Helper\Reflector;
use uiawesome\model\caster\ObjectCaster;
use uiawesome\model\{Mapper, Violation};

/**
 * Creates forms for typed objects.
 *
 * Configure one instance with the validator and the translator of the application. Requests can share it.
 *
 * Usage example:
 * ```php
 * $forms = new \uiawesome\model\form\FormFactory(
 *     translator: static fn(string $message, array $parameters): string => Yii::t('app', $message, $parameters),
 * );
 * $form = $forms->create(SignIn::class)->submit($_POST);
 * ```
 */
final readonly class FormFactory
{
    /**
     * Translator of every text that a form gives.
     *
     * @phpstan-var Closure(string, array<string, float|int|string>): string
     */
    private Closure $translator;

    /**
     * Creates the factory.
     *
     * @param Mapper $mapper Mapper that creates the objects.
     * @param ValidatorInterface|null $validator Validator of the objects, or `null` for none.
     * @param Closure|null $translator Function that receives a message and its parameters and returns the text, or
     * `null` to keep the messages in English.
     *
     * @phpstan-param (Closure(string, array<string, float|int|string>): string)|null $translator
     */
    public function __construct(
        private Mapper $mapper = new Mapper(),
        private ValidatorInterface|null $validator = null,
        Closure|null $translator = null,
    ) {
        $this->translator = $translator ?? self::format(...);
    }

    /**
     * Creates a form with the defaults of a class.
     *
     * @param string $class Class of the object that the form creates.
     * @param string|null $name Name that prefixes the names of the fields, an empty string for no prefix, or `null` for
     * the class name without its namespace.
     *
     * @return Form Form without input.
     *
     * @phpstan-template T of object
     *
     * @phpstan-param class-string<T> $class
     *
     * @phpstan-return Form<T>
     */
    public function create(string $class, string|null $name = null): Form
    {
        return new Form(
            $class,
            $name ?? Reflector::shortName($class),
            $this->defaults($class),
            $this->mapper,
            $this->validator,
            $this->translator,
        );
    }

    /**
     * Returns the defaults of a class as input.
     *
     * @param string $class Class to read.
     *
     * @return array Input indexed by key.
     *
     * @phpstan-param class-string $class
     *
     * @phpstan-return array<string, mixed>
     */
    private function defaults(string $class): array
    {
        $defaults = [];

        foreach ($this->mapper->properties($class) as $property) {
            $defaults[$property->key] = $property->required && $property->input instanceof ObjectCaster
                ? $this->defaults($property->input->class)
                : $property->default();
        }

        return $defaults;
    }

    /**
     * Returns a message with its parameters.
     *
     * @param string $message Message with the names of its parameters in braces.
     * @param array $parameters Parameters indexed by name.
     *
     * @phpstan-param array<string, float|int|string> $parameters
     */
    private static function format(string $message, array $parameters): string
    {
        return (string) new Violation('', $message, $parameters);
    }
}
