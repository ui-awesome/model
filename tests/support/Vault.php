<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use SensitiveParameter;

/**
 * Stub class with a nested object that is secret as a whole.
 */
final readonly class Vault
{
    public function __construct(#[SensitiveParameter] public Address $address) {}
}
