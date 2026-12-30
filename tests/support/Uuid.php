<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use DomainException;
use Override;
use Stringable;
use uiawesome\model\attribute\Factory;

use function preg_match;

/**
 * Stub value object with a private constructor and a static method that reads text.
 */
#[Factory([self::class, 'fromString'])]
final readonly class Uuid implements Stringable
{
    private function __construct(private string $text) {}

    #[Override]
    public function __toString(): string
    {
        return $this->text;
    }

    public static function fromString(string $text): self
    {
        return preg_match('/^[0-9a-f]{8}$/D', $text) === 1 ? new self($text) : throw new DomainException('Bad ID.');
    }
}
