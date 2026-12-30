<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\{Label, Range};

/**
 * Stub nested object with a default.
 */
final readonly class Address
{
    public function __construct(
        #[Label(placeholder: 'Main 1')]
        public string $street,
        #[Range(max: 20)]
        public string $city,
        public string $country = 'PE',
    ) {}
}
