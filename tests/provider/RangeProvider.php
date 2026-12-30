<?php

declare(strict_types=1);

namespace uiawesome\model\tests\provider;

use stdClass;
use uiawesome\model\attribute\Range;
use uiawesome\model\Reason;

/**
 * Data provider for {@see \uiawesome\model\tests\attribute\RangeTest} test cases.
 */
final class RangeProvider
{
    /**
     * @phpstan-return iterable<string, array{Range, mixed, Reason, array<string, float|int>}>
     */
    public static function invalid(): iterable
    {
        yield 'decimal above' => [new Range(max: 1.5), 1.6, Reason::MAX_NUMBER, ['max' => 1.5]];
        yield 'list with too few items' => [new Range(min: 1), [], Reason::MIN_ITEMS, ['min' => 1]];
        yield 'list with too many items' => [new Range(max: 1), [1, 2], Reason::MAX_ITEMS, ['max' => 1]];
        yield 'number above' => [new Range(1, 3), 4, Reason::MAX_NUMBER, ['max' => 3]];
        yield 'number below' => [new Range(1, 3), 0, Reason::MIN_NUMBER, ['min' => 1]];
        yield 'object' => [new Range(1), new stdClass(), Reason::INVALID, []];
        yield 'text too long' => [new Range(max: 2), 'añb', Reason::MAX_LENGTH, ['max' => 2]];
        yield 'text too short' => [new Range(min: 3), 'añ', Reason::MIN_LENGTH, ['min' => 3]];
    }

    /**
     * @phpstan-return iterable<string, array{Range, mixed}>
     */
    public static function valid(): iterable
    {
        yield 'decimal at the maximum' => [new Range(max: 1.5), 1.5];
        yield 'list at both limits' => [new Range(1, 1), ['a']];
        yield 'no limits' => [new Range(), 0];
        yield 'number at the maximum' => [new Range(1, 3), 3];
        yield 'number at the minimum' => [new Range(1, 3), 1];
        yield 'text at both limits in characters' => [new Range(3, 3), 'añb'];
    }
}
