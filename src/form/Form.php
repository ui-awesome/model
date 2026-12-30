<?php

declare(strict_types=1);

namespace uiawesome\model\form;

use Closure;
use InvalidArgumentException;
use LogicException;
use uiawesome\model\attribute\Date;
use uiawesome\model\CasterInterface;
use uiawesome\model\caster\{EnumCaster, ListCaster, ObjectCaster, ScalarCaster, ValueCaster};
use uiawesome\model\exception\{MappingException, Message};
use uiawesome\model\{Mapper, Violation};

use function array_column;
use function array_intersect_key;
use function array_map;
use function explode;
use function in_array;
use function is_array;
use function is_object;
use function str_starts_with;

/**
 * Joins a class with the input of a person, and gives either the typed object or the errors.
 *
 * A form does not change: {@see fill()}, {@see submit()} and {@see withError()} return another one. It keeps the input
 * as the person typed it, so a form that is not valid can be shown again.
 *
 * @template T of object
 */
final class Form
{
    /**
     * Object created from the input, or `null` when the form has no valid input.
     *
     * @var T|null
     */
    private object|null $object = null;
    /**
     * Whether the form received input.
     */
    private bool $submitted = false;
    /**
     * Reasons why the input is not valid.
     *
     * @var list<Violation>
     */
    private array $violations = [];

    /**
     * Creates a form without input. Use {@see FormFactory::create()} instead.
     *
     * @internal
     *
     * @param string $class Class of the object.
     * @param string $name Name that prefixes the names of the fields, or an empty string for none.
     * @param array $input Initial input indexed by key.
     * @param Mapper $mapper Mapper that creates the object.
     * @param ValidatorInterface|null $validator Validator of the object, or `null` for none.
     * @param Closure $translator Function that receives a message and its parameters and returns the text.
     *
     * @phpstan-param class-string<T> $class
     * @phpstan-param mixed[] $input
     * @phpstan-param Closure(string, array<string, float|int|string>): string $translator
     */
    public function __construct(
        private readonly string $class,
        /**
         * Name that prefixes the names of the fields, or an empty string for none.
         */
        public readonly string $name,
        private array $input,
        private readonly Mapper $mapper,
        private readonly ValidatorInterface|null $validator,
        private readonly Closure $translator,
    ) {}

    /**
     * Returns the object.
     *
     * @throws LogicException if the form has no valid input.
     *
     * @return object Object created from the input.
     *
     * @phpstan-return T
     */
    public function data(): object
    {
        return $this->object !== null && $this->violations === []
            ? $this->object
            : throw new LogicException(Message::FORM_NOT_VALID->getMessage($this->class));
    }

    /**
     * Returns every error, for a summary.
     *
     * @return array Translated errors indexed by the path of the field, with an empty path for errors of the form.
     *
     * @phpstan-return array<string, list<string>>
     */
    public function errors(): array
    {
        $errors = [];

        foreach ($this->violations as $violation) {
            $errors[$violation->path][] = ($this->translator)($violation->message, $violation->parameters);
        }

        return $errors;
    }

    /**
     * Returns everything that the markup of a field needs.
     *
     * One control shows a list of values, so the field of the list has the errors of its items too. The items of a list of
     * objects have fields of their own, which show theirs.
     *
     * @param string $path Property names and list keys joined with dots, such as `address.city` or `items.0.sku`.
     *
     * @throws InvalidArgumentException if the class has no such property, or input cannot set it.
     */
    public function field(string $path): Field
    {
        $caster = new ObjectCaster($this->class, $this->mapper);
        $constraints = [];
        $name = $this->name;
        $property = null;
        $sensitive = false;
        $value = $this->input;

        foreach (explode('.', $path) as $key) {
            if ($caster instanceof ListCaster) {
                $caster = $caster->item;
                // The constraints of a list limit its items as a whole, not each one.
                $constraints = [];
            } else {
                $property = $caster instanceof ObjectCaster
                    ? $this->mapper->properties($caster->class)[$key] ?? null
                    : null;
                $caster = $property->input
                    ?? throw new InvalidArgumentException(Message::FIELD_NOT_FOUND->getMessage($this->class, $path));
                $constraints = $property->constraints;
                $key = $property->key;
                $sensitive = $sensitive || $property->sensitive;
            }

            $name = $name === '' ? $key : "{$name}[{$key}]";

            $value = is_array($value) ? $value[$key] ?? null : null;
        }

        $type = InputType::fromCaster($caster);

        $multiple = $caster instanceof ListCaster;

        $errors = [];

        foreach ($this->violations as $violation) {
            if (
                $violation->path === $path
                || ($multiple && $type !== InputType::GROUP && str_starts_with($violation->path, "{$path}."))
            ) {
                $errors[] = ($this->translator)($violation->message, $violation->parameters);
            }
        }

        return new Field(
            name: $name,
            label: $this->translate($property->label),
            hint: $this->translate($property->hint),
            placeholder: $this->translate($property->placeholder),
            type: $sensitive ? InputType::PASSWORD : $type,
            required: $property->required,
            multiple: $multiple,
            options: $this->options($multiple ? $caster->item : $caster),
            constraints: $constraints,
            step: self::step($caster),
            value: $sensitive ? null : $value,
            errors: $errors,
            valid: $this->submitted && $errors === [],
        );
    }

    /**
     * Returns the form with initial values, for example to edit an object.
     *
     * The form that it returns waits for input again: it has no object and no errors.
     *
     * @param array|object $data Object to edit, or input indexed by key. Other properties of the class keep their value;
     * a nested object or a list is replaced as a whole.
     *
     * @phpstan-param mixed[]|object $data
     *
     * @phpstan-return self<T>
     */
    public function fill(array|object $data): self
    {
        $form = clone $this;
        $form->input = (is_object($data) ? $this->mapper->toArray($data) : $data) + $this->input;
        $form->object = null;
        $form->submitted = false;
        $form->violations = [];

        return $form;
    }

    /**
     * Checks whether the form received input and every value is valid.
     */
    public function isValid(): bool
    {
        return $this->object !== null && $this->violations === [];
    }

    /**
     * Returns the form with the input of a request.
     *
     * The form reads the array with its name, or its own keys when it has no name. Without them the request is not for
     * this form, and the form stays as it is.
     *
     * @param array $request Input of the request indexed by key.
     *
     * @phpstan-param mixed[] $request
     *
     * @phpstan-return self<T>
     */
    public function submit(array $request): self
    {
        $input = $this->name === ''
            ? array_intersect_key($request, array_column($this->mapper->properties($this->class), 'key', 'key'))
            : $request[$this->name] ?? null;

        if (!is_array($input) || $input === []) {
            return $this;
        }

        $form = clone $this;
        $form->input = $input;
        $form->object = null;
        $form->submitted = true;
        $form->violations = [];

        try {
            $form->object = $this->mapper->map($this->class, $input);

            foreach ($this->validator?->validate($form->object) ?? [] as $violation) {
                $form->violations[] = $violation;
            }
        } catch (MappingException $exception) {
            $form->violations = $exception->violations;
        }

        return $form;
    }

    /**
     * Returns the form with another error, for example one that only a service can find.
     *
     * @param string $path Path of the field, or an empty string for the form as a whole.
     * @param string $message Message, also the key for the translator. Names in braces are parameters.
     * @param array $parameters Parameters of the message, indexed by name.
     *
     * @phpstan-param array<string, float|int|string> $parameters
     *
     * @phpstan-return self<T>
     */
    public function withError(string $path, string $message, array $parameters = []): self
    {
        $form = clone $this;
        $form->violations[] = new Violation($path, $message, $parameters);

        return $form;
    }

    /**
     * Returns the options of a choice.
     *
     * @param CasterInterface $caster Caster of the field, or of the items of its list.
     *
     * @return array Translated labels indexed by value, empty when the field is not a choice.
     *
     * @phpstan-return array<int|string, string>
     */
    private function options(CasterInterface $caster): array
    {
        return $caster instanceof EnumCaster ? array_map($this->translate(...), $caster->labels) : [];
    }

    /**
     * Returns the `step` attribute with which a browser accepts every value of the type.
     *
     * @param CasterInterface $caster Caster of the field.
     *
     * @return string|null Value of the attribute, or `null` when the default of HTML fits.
     */
    private static function step(CasterInterface $caster): string|null
    {
        return match (true) {
            $caster instanceof Date && in_array($caster->format, ['H:i:s', 'Y-m-d\TH:i:s'], true) => '1',
            $caster instanceof ValueCaster => self::step($caster->value),
            $caster === ScalarCaster::FLOAT => 'any',
            default => null,
        };
    }

    /**
     * Translates a text without parameters.
     *
     * @param string $text Text, also the key for the translator.
     */
    private function translate(string $text): string
    {
        return $text === ''
            ? ''
            : ($this->translator)($text, []);
    }
}
