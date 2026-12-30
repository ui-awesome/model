<?php

declare(strict_types=1);

namespace uiawesome\model;

use LogicException;
use Throwable;
use uiawesome\model\exception\MappingException;

use function array_key_exists;
use function array_keys;
use function array_push;
use function get_debug_type;
use function get_object_vars;
use function in_array;
use function is_string;
use function trim;

/**
 * Creates typed objects from input, and converts them back.
 *
 * The constructor of a class says what its input must have: the types to convert to, the defaults, and the properties
 * that accept `null`. A missing key, `null` and an empty string all mean that the input has no value. The mapper keeps
 * the description of each class, which never changes, so requests can share an instance.
 */
final class Mapper
{
    /**
     * Properties of the classes already read, indexed by class and name.
     *
     * @var array<class-string, array<string, Property>>
     */
    private array $properties = [];
    /**
     * Reader of the classes not read yet.
     */
    private readonly PropertyReader $reader;

    /**
     * Creates a mapper.
     *
     * @param array $casters Casters indexed by the class or interface of their values, for classes that cannot have an
     * attribute.
     *
     * @phpstan-param array<class-string, CasterInterface> $casters
     */
    public function __construct(array $casters = [])
    {
        $this->reader = new PropertyReader($this, $casters);
    }

    /**
     * Creates an object from input.
     *
     * @param string $class Class of the object.
     * @param array $input Input indexed by key.
     *
     * @throws LogicException if the class has a type that cannot be converted.
     * @throws MappingException if the input is not valid, with a violation for each property.
     *
     * @return object Object with every value converted.
     *
     * @phpstan-template T of object
     *
     * @phpstan-param class-string<T> $class
     * @phpstan-param mixed[] $input
     *
     * @phpstan-return T
     */
    public function map(string $class, array $input): object
    {
        $arguments = [];
        $assignments = [];
        $stored = [];
        $violations = [];

        foreach ($this->properties($class) as $name => $property) {
            $given = array_key_exists($property->key, $input);

            $value = $input[$property->key] ?? null;

            unset($input[$property->key]);

            if ($property->input === null) {
                continue;
            }

            if ($property->trim && is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '') {
                if ($property->required) {
                    $violations[] = new Violation($name, Reason::REQUIRED->value);

                    continue;
                }

                if ($property->optional && !($given && $property->nullable)) {
                    continue;
                }

                $value = null;
            } else {
                try {
                    $raw = in_array(get_debug_type($value), $property->hookTypes, true);

                    if (!$raw) {
                        $value = $property->input->cast($value);
                    }

                    if ($raw && $property->output !== null) {
                        // A hook that receives the input as it is converts it, so the constraints check the value that
                        // it stores.
                        $stored[$name] = $property->constraints;
                    } else {
                        foreach ($property->constraints as $constraint) {
                            $constraint->check($value);
                        }
                    }
                } catch (Throwable $exception) {
                    array_push($violations, ...Violation::fromException($name, $exception));

                    continue;
                }
            }

            if ($property->target === null) {
                $arguments[$name] = $value;
            } else {
                $assignments[$name] = [$property->target, $value];
            }
        }

        foreach (array_keys($input) as $key) {
            $violations[] = new Violation((string) $key, Reason::UNEXPECTED->value);
        }

        if ($violations !== []) {
            throw new MappingException($violations);
        }

        $path = '';

        try {
            $object = new $class(...$arguments);

            foreach ($assignments as $path => [$target, $value]) {
                $target->setValue($object, $value);
            }

            // A `get` hook can read another property, so every property has its value first.
            foreach ($assignments as $path => [$target]) {
                foreach ($stored[$path] ?? [] as $constraint) {
                    $constraint->check($target->getValue($object));
                }
            }
        } catch (Throwable $exception) {
            throw new MappingException(Violation::fromException($path, $exception));
        }

        return $object;
    }

    /**
     * Returns the properties of a class: the parameters of its constructor, and then its other public properties.
     *
     * @param string $class Class to describe.
     *
     * @throws LogicException if the class has a type that cannot be converted.
     *
     * @return array Properties indexed by name.
     *
     * @phpstan-param class-string $class
     *
     * @phpstan-return array<string, Property>
     */
    public function properties(string $class): array
    {
        return $this->properties[$class] ??= $this->reader->read($class);
    }

    /**
     * Converts the public properties of an object back to input.
     *
     * @param object $object Object to convert.
     *
     * @throws LogicException if the class has a type that cannot be converted.
     *
     * @return array Input indexed by key, with nested objects as arrays.
     *
     * @phpstan-return array<string, mixed>
     */
    public function toArray(object $object): array
    {
        $input = [];
        $values = get_object_vars($object);

        foreach ($this->properties($object::class) as $name => $property) {
            if ($property->output !== null) {
                $value = $values[$name] ?? null;
                $input[$property->key] = $value === null ? null : $property->output->uncast($value);
            }
        }

        return $input;
    }
}
