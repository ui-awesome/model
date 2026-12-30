<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;

/**
 * Names the input key of a property when it differs from the property name.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Key
{
    /**
     * Creates the attribute.
     *
     * @param string $name Input key.
     */
    public function __construct(
        /**
         * Input key.
         */
        public string $name,
    ) {}
}
