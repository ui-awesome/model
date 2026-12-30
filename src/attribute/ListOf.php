<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;

/**
 * Declares the type of the items of a property of type `array`.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class ListOf
{
    /**
     * Creates the attribute.
     *
     * @param string $type Class of the items, or the name of a type of PHP.
     *
     * @phpstan-param 'array'|'bool'|'float'|'int'|'string'|class-string $type
     */
    public function __construct(
        /**
         * Class of the items, or the name of a type of PHP.
         */
        public string $type,
    ) {}
}
