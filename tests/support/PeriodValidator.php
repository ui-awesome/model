<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

use Generator;
use Override;
use uiawesome\model\form\ValidatorInterface;
use uiawesome\model\Violation;

/**
 * Stub validator of an application.
 */
final readonly class PeriodValidator implements ValidatorInterface
{
    /**
     * @phpstan-return Generator<int, Violation>
     */
    #[Override]
    public function validate(object $object): Generator
    {
        if ($object instanceof Period && $object->start->format('Y') !== '2026') {
            yield new Violation('start', 'Choose a date of {year}.', ['year' => 2026]);
            yield new Violation('', 'Choose another period.');
        }
    }
}
