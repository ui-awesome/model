<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use DateTimeImmutable;
use DateTimeInterface;
use DomainException;
use uiawesome\model\attribute\{Key, Label, ListOf, Range};

use function ctype_digit;
use function explode;
use function is_string;
use function trim;

/**
 * Stub class whose constructor takes nothing, with property hooks and restricted visibility.
 */
final class Hooked
{
    /**
     * Amount that accepts its own text form.
     */
    public Money $amount {
        set(Money|string $value) => is_string($value) ? new Money((int) $value, Currency::PEN) : $value;
    }

    public DateTimeImmutable|null $at = null {
        set(DateTimeInterface|null $value) => $value === null ? null : DateTimeImmutable::createFromInterface($value);
    }

    #[Key('new-code')]
    #[Label('Access code')]
    #[Range(min: 2)]
    public string $code {
        set {
            $this->hash = "hash of {$value}";
        }
    }

    public private(set) int $counter = 0;
    public private(set) int $guarded = 0;
    public private(set) string $hash = '';

    /**
     * @var list<string>
     */
    #[ListOf('string')]
    public array $labels = [];

    /**
     * Code that only its hook reads, as text or as a number.
     */
    #[Range(min: 4)]
    public string $pin {
        set(int|string $value) {
            $this->hash = "hash of pin {$value}";
        }
    }

    #[Range(max: 100)]
    public int $quantity = 5 {
        set(int|string $value) {
            if (is_string($value) && !ctype_digit($value)) {
                throw new DomainException('Use digits.');
            }

            $this->quantity = (int) $value;
        }
    }
    public static string $shared = 'shared';

    public string $summary {
        get => "{$this->quantity} units";
    }

    public string $title;

    /**
     * @var list<string>
     */
    public array $words = [] {
        /**
         * @param list<string>|string $value
         */
        set(array|string $value) => is_string($value) ? explode(' ', trim($value)) : $value;
    }

    public function __construct()
    {
        $this->amount = new Money(0, Currency::EUR);

        $this->title = '';
    }
}
