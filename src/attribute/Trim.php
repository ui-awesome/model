<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;

/**
 * Removes whitespace around the input before its conversion, so that input with only whitespace has no value.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Trim {}
