<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\ListOf;

/**
 * Stub nested object whose constructor takes only a list.
 */
final readonly class Shelf
{
    /**
     * @param list<string> $books
     */
    public function __construct(#[ListOf('string')] public array $books = []) {}
}
