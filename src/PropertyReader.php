<?php

declare(strict_types=1);

namespace uiawesome\model;

use BackedEnum;
use DateTimeImmutable;
use LogicException;
use PropertyHookType;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use SensitiveParameter;
use uiawesome\model\attribute\{Date, Key, Label, ListOf, Trim};
use uiawesome\model\caster\{
    EnumCaster,
    InstanceCaster,
    ListCaster,
    ObjectCaster,
    ScalarCaster,
    ValueCaster,
};
use uiawesome\model\exception\Message;

use function array_any;
use function array_map;
use function array_unique;
use function class_exists;
use function count;
use function interface_exists;
use function is_a;

/**
 * Reads the properties of a class once, so that mapping its objects needs no reflection.
 *
 * @internal
 */
final readonly class PropertyReader
{
    /**
     * Creates the reader.
     *
     * @param Mapper $mapper Mapper that creates nested objects.
     * @param array $casters Casters indexed by the class or interface of their values.
     *
     * @phpstan-param array<class-string, CasterInterface> $casters
     */
    public function __construct(private Mapper $mapper, private array $casters) {}

    /**
     * Reads the parameters of the constructor, and then the public properties that it does not take.
     *
     * @param string $class Class to read.
     *
     * @throws LogicException if a type cannot be converted, or two properties have the same input key.
     *
     * @return array Properties indexed by name.
     *
     * @phpstan-param class-string $class
     *
     * @phpstan-return array<string, Property>
     */
    public function read(string $class): array
    {
        $reflection = new ReflectionClass($class);

        $constructor = $reflection->getConstructor();

        $properties = [];

        if ($constructor !== null) {
            foreach ($constructor->getParameters() as $parameter) {
                $name = $parameter->getName();

                if ($parameter->isVariadic()) {
                    throw new LogicException(
                        Message::TYPE_NOT_SUPPORTED->getMessage("...\${$name}", $class),
                    );
                }

                $properties[$name] = $this->property(
                    $parameter,
                    $reflection->hasProperty($name) ? $reflection->getProperty($name) : null,
                    $constructor->class,
                );
            }
        }

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if (!$property->isStatic()) {
                $properties[$property->getName()] ??= $this->property($property, $property, $property->class);
            }
        }

        $keys = array_map(static fn(Property $property): string => $property->key, $properties);

        if (count(array_unique($keys)) !== count($keys)) {
            throw new LogicException(
                Message::DUPLICATE_KEY->getMessage($class),
            );
        }

        return $properties;
    }

    /**
     * Returns the attributes of a class or interface.
     *
     * @param string $attribute Class or interface of the attributes.
     * @param ReflectionClass|ReflectionParameter|ReflectionProperty ...$reflectors Declarations to look in, in order.
     *
     * @return array Attributes.
     *
     * @phpstan-template T of object
     *
     * @phpstan-param class-string<T> $attribute
     * @phpstan-param ReflectionClass<object>|ReflectionParameter|ReflectionProperty ...$reflectors
     *
     * @phpstan-return list<T>
     */
    private static function attributes(
        string $attribute,
        ReflectionClass|ReflectionParameter|ReflectionProperty ...$reflectors,
    ): array {
        $attributes = [];

        foreach ($reflectors as $reflector) {
            foreach ($reflector->getAttributes($attribute, ReflectionAttribute::IS_INSTANCEOF) as $reflection) {
                $attributes[] = $reflection->newInstance();
            }
        }

        return $attributes;
    }

    /**
     * Returns the caster of a class from its declaration.
     *
     * @param string $class Class or interface of the value.
     *
     * @phpstan-param class-string $class
     */
    private function classCaster(string $class): CasterInterface
    {
        foreach ($this->casters as $registered => $caster) {
            if (is_a($class, $registered, true)) {
                return $caster;
            }
        }

        $reflection = new ReflectionClass($class);

        $parameters = $reflection->getConstructor()?->getParameters() ?? [];

        $value = count($parameters) === 1 && !$parameters[0]->isVariadic()
            ? ScalarCaster::tryFrom(self::typeName($parameters[0]->getType()))
            : null;

        return self::attributes(CasterInterface::class, $reflection)[0] ?? match (true) {
            is_a($class, BackedEnum::class, true) => new EnumCaster($class),
            is_a(DateTimeImmutable::class, $class, true) => new Date(),
            // A constructor without types cannot check its input, so a request must never reach it.
            !$reflection->isInstantiable(),
            array_any($parameters, static fn(ReflectionParameter $parameter): bool => !$parameter->hasType())
                => new InstanceCaster($class),
            $value === null, $value === ScalarCaster::ARRAY => new ObjectCaster($class, $this->mapper),
            default => new ValueCaster($class, $parameters[0]->getName(), $value),
        };
    }

    /**
     * Describes a property.
     *
     * @param ReflectionParameter|ReflectionProperty $source Constructor parameter, or the property when the constructor
     * does not take it.
     * @param ReflectionProperty|null $property Property with the name of the source, if the class has one.
     * @param string $owner Class that declares the source.
     *
     * @throws LogicException if the type cannot be converted.
     */
    private function property(
        ReflectionParameter|ReflectionProperty $source,
        ReflectionProperty|null $property,
        string $owner,
    ): Property {
        $isParameter = $source instanceof ReflectionParameter;

        $readable = $property?->isPublic() === true
            && (!$property->isVirtual() || $property->hasHook(PropertyHookType::Get));
        $settable = $isParameter ? $source->getType() : $source->getSettableType();
        $writable = $isParameter || (
            !$source->isPrivateSet()
            && !$source->isProtectedSet()
            && (!$source->isVirtual() || $source->hasHook(PropertyHookType::Set))
        );

        // PHP copies the attributes of a promoted parameter to its property.
        $reflectors = $isParameter && $property !== null && !$source->isPromoted()
            ? [$source, $property]
            : [$property ?? $source];

        $list = self::attributes(ListOf::class, ...$reflectors)[0] ?? null;

        $caster = $list === null
            ? self::attributes(CasterInterface::class, ...$reflectors)[0] ?? null
            : new ListCaster($this->typeCaster($list->type, $owner));

        $input = $writable ? $caster ?? $this->typeCaster($source->getType(), $owner) : null;

        return new Property(
            $source,
            self::attributes(Key::class, ...$reflectors)[0]->name ?? $source->getName(),
            self::attributes(Label::class, ...$reflectors)[0] ?? new Label(),
            $input,
            $caster === null && $settable instanceof ReflectionUnionType
                ? array_map(static fn(ReflectionType $type): string => (string) $type, $settable->getTypes())
                : [],
            $readable ? $caster ?? $this->typeCaster($property->getType(), $property->class) : null,
            $settable === null || $settable->allowsNull(),
            $isParameter
                ? $source->isDefaultValueAvailable()
                : $source->hasDefaultValue() || $source->isVirtual(),
            $isParameter && $source->getAttributes(SensitiveParameter::class) !== [],
            self::attributes(Trim::class, ...$reflectors) !== [],
            self::attributes(ConstraintInterface::class, ...$reflectors),
        );
    }

    /**
     * Returns the caster of a type.
     *
     * @param ReflectionType|string|null $type Type, its name, or `null` when the declaration has none.
     * @param string $owner Class that declares the type.
     *
     * @throws LogicException if the type cannot be converted.
     */
    private function typeCaster(ReflectionType|string|null $type, string $owner): CasterInterface
    {
        $name = self::typeName($type);

        $class = $name === 'self' ? $owner : $name;

        return ScalarCaster::tryFrom($name) ?? (class_exists($class) || interface_exists($class)
            ? $this->classCaster($class)
            : throw new LogicException(Message::TYPE_NOT_SUPPORTED->getMessage($name, $owner)));
    }

    /**
     * Returns the name of a type without the mark of a type that accepts `null`.
     *
     * @param ReflectionType|string|null $type Type, its name, or `null` when the declaration has none.
     */
    private static function typeName(ReflectionType|string|null $type): string
    {
        return $type instanceof ReflectionNamedType
            ? $type->getName()
            : (string) ($type ?? 'mixed');
    }
}
