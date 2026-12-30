<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use uiawesome\model\attribute\{Key, Label, Trim};

use function strtoupper;

/**
 * Stub class whose constructor takes a parameter that it stores elsewhere.
 */
final readonly class Plain
{
    #[Key('heading')]
    #[Label('Heading')]
    public Slug $title;

    private string $stored;

    public function __construct(#[Trim] string $title, string $token = 'none', private string $secret = '')
    {
        $this->title = new Slug($title);
        $this->stored = strtoupper($token);
    }

    public function reveal(): string
    {
        return "{$this->stored} {$this->secret}";
    }
}
