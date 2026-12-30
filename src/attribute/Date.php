<?php

declare(strict_types=1);

namespace uiawesome\model\attribute;

use Attribute;
use DateTimeImmutable;
use DateTimeInterface;
use Override;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\InvalidValueException;
use uiawesome\model\Reason;

use function is_string;
use function str_ends_with;
use function substr;

/**
 * Reads and writes a date in one format.
 *
 * A property of type `DateTimeImmutable` needs the attribute only to change the format. The default reads ISO 8601
 * dates, with or without time and offset, and writes them with both.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Date implements CasterInterface
{
    /**
     * Formats to read when there is no other: ISO 8601, from the most to the least precise.
     */
    private const array ISO_8601 = [
        'Y-m-d\TH:i:s.uP',
        'Y-m-d\TH:i:sP',
        'Y-m-d\TH:i:s',
        'Y-m-d\TH:i',
        'Y-m-d',
    ];

    /**
     * Creates the caster.
     *
     * @param string $format Format of the date, as in `DateTimeInterface::format()`; empty for ISO 8601. A format that
     * ends with seconds also reads text without them.
     */
    public function __construct(
        /**
         * Format of the date; empty for ISO 8601.
         */
        public string $format = '',
    ) {}

    /**
     * Converts text, or another date, to a date.
     *
     * @param mixed $input Text in the format, or a date.
     *
     * @throws InvalidValueException if the input is not a date in the format, or the date does not exist.
     */
    #[Override]
    public function cast(mixed $input): DateTimeImmutable
    {
        if ($input instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($input);
        }

        if (is_string($input)) {
            $formats = match (true) {
                $this->format === '' => self::ISO_8601,
                // A browser leaves out the seconds of a time on the minute.
                str_ends_with($this->format, ':s') => [$this->format, substr($this->format, 0, -2)],
                default => [$this->format],
            };

            foreach ($formats as $format) {
                $date = DateTimeImmutable::createFromFormat("!{$format}", $input);

                // PHP moves a date that does not exist, such as February 30, to the next month with a warning.
                if ($date !== false && DateTimeImmutable::getLastErrors() === false) {
                    return $date;
                }
            }
        }

        throw new InvalidValueException(Reason::DATE->value);
    }

    /**
     * Returns the date in its format, or in ISO 8601 without losing its fraction of a second.
     *
     * @param mixed $value Date.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return match (true) {
            !$value instanceof DateTimeInterface => $value,
            $this->format !== '' => $value->format($this->format),
            $value->format('u') === '000000' => $value->format(DateTimeInterface::ATOM),
            default => $value->format(self::ISO_8601[0]),
        };
    }
}
