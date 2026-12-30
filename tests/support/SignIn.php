<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use SensitiveParameter;
use uiawesome\model\attribute\Label;

/**
 * Stub object of the smallest realistic form.
 */
final readonly class SignIn
{
    public function __construct(
        #[Label('Email address', hint: 'The one you registered with.', placeholder: 'name@example.com')]
        public Email $email,
        #[SensitiveParameter]
        public string $password,
        public bool $remember = false,
    ) {}
}
