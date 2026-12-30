<?php

declare(strict_types=1);

namespace uiawesome\model\caster;

use Override;
use Throwable;
use uiawesome\model\CasterInterface;
use uiawesome\model\exception\{InvalidValueException, MappingException};
use uiawesome\model\{Reason, Violation};

use function array_map;
use function array_push;
use function is_array;

/**
 * Converts every item of a list.
 */
final readonly class ListCaster implements CasterInterface
{
    /**
     * Creates the caster.
     *
     * @param CasterInterface $item Caster of the items.
     */
    public function __construct(
        /**
         * Caster of the items.
         */
        public CasterInterface $item,
    ) {}

    /**
     * Converts the items.
     *
     * @param mixed $input Array of items. Its keys only identify the items in the violations.
     *
     * @throws InvalidValueException if the input is not an array.
     * @throws MappingException if an item has no value or is not valid.
     *
     * @return array Converted items.
     *
     * @phpstan-return list<mixed>
     */
    #[Override]
    public function cast(mixed $input): array
    {
        if (!is_array($input)) {
            throw new InvalidValueException(
                Reason::LIST->value,
            );
        }

        $items = [];
        $violations = [];

        foreach ($input as $key => $item) {
            if ($item === null || $item === '') {
                $violations[] = new Violation((string) $key, Reason::REQUIRED->value);

                continue;
            }

            try {
                $items[] = $this->item->cast($item);
            } catch (Throwable $exception) {
                array_push($violations, ...Violation::fromException((string) $key, $exception));
            }
        }

        return $violations === []
            ? $items
            : throw new MappingException(
                $violations,
            );
    }

    /**
     * Converts every item back to its input.
     *
     * @param mixed $value List of items.
     */
    #[Override]
    public function uncast(mixed $value): mixed
    {
        return is_array($value)
            ? array_map($this->item->uncast(...), $value)
            : $value;
    }
}
