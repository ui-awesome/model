<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;

/**
 * Describes a property to the person who fills in the form, or names a case of an enum in a list of options.
 *
 * Every text is also the key for a translator.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT | Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Label
{
    /**
     * Creates the attribute.
     *
     * @param string|null $text Label, or `null` to create it from the name.
     * @param string $hint Help for the person who fills in the field.
     * @param string $placeholder Example of a value.
     */
    public function __construct(
        /**
         * Label, or `null` to create it from the name.
         */
        public string|null $text = null,
        /**
         * Help for the person who fills in the field.
         */
        public string $hint = '',
        /**
         * Example of a value.
         */
        public string $placeholder = '',
    ) {}
}
