<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub value object whose only value accepts `null`.
 */
final readonly class Nickname
{
    public function __construct(public string|null $text = null) {}
}
