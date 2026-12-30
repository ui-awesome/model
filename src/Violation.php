<?php

declare(strict_types=1);

namespace uiawesome\model;

use DomainException;
use InvalidArgumentException;
use Override;
use Stringable;
use Throwable;
use uiawesome\model\exception\{InvalidValueException, MappingException};
use ValueError;

use function array_map;
use function strtr;

/**
 * Describes why the input of one property is not valid.
 */
final readonly class Violation implements Stringable
{
    /**
     * Creates a violation.
     *
     * @param string $path Property names and list keys joined with dots, such as `items.0.sku`; empty for the object as
     * a whole.
     * @param string $message Message, also the key for a translator. Names in braces are parameters.
     * @param array $parameters Parameters of the message, indexed by name.
     *
     * @phpstan-param array<string, float|int|string> $parameters
     */
    public function __construct(
        /**
         * Property names and list keys joined with dots; empty for the object as a whole.
         */
        public string $path,
        /**
         * Message, also the key for a translator.
         */
        public string $message,
        /**
         * Parameters of the message, indexed by name.
         *
         * @phpstan-var array<string, float|int|string>
         */
        public array $parameters = [],
    ) {}

    /**
     * Returns the message with its parameters.
     */
    #[Override]
    public function __toString(): string
    {
        $replacements = [];

        foreach ($this->parameters as $name => $value) {
            $replacements["{{$name}}"] = "{$value}";
        }

        return strtr($this->message, $replacements);
    }

    /**
     * Describes the exception of code that rejected a value.
     *
     * Value objects, casters, constraints and property hooks reject a value with {@see InvalidValueException}, or with a
     * `DomainException`, an `InvalidArgumentException` or a `ValueError`. Any other exception is a failure of the
     * application.
     *
     * @param string $path Path of the property that received the value.
     * @param Throwable $exception Exception to describe.
     *
     * @throws Throwable if the exception is not about the value.
     *
     * @return array Violations below the path.
     *
     * @phpstan-return list<self>
     */
    public static function fromException(string $path, Throwable $exception): array
    {
        return match (true) {
            $exception instanceof MappingException => array_map(
                static fn(self $violation): self => $violation->under($path),
                $exception->violations,
            ),
            $exception instanceof InvalidValueException => [
                new self($path, $exception->getMessage(), $exception->parameters),
            ],
            $exception instanceof DomainException, $exception instanceof InvalidArgumentException => [
                new self($path, $exception->getMessage() === '' ? Reason::INVALID->value : $exception->getMessage()),
            ],
            // PHP writes these messages for developers.
            $exception instanceof ValueError => [new self($path, Reason::INVALID->value)],
            default => throw $exception,
        };
    }

    /**
     * Returns the violation with its path moved below another one.
     *
     * @param string $path Path of the object or list that has the property.
     */
    private function under(string $path): self
    {
        $separator = $path === '' || $this->path === '' ? '' : '.';

        return new self("{$path}{$separator}{$this->path}", $this->message, $this->parameters);
    }
}
