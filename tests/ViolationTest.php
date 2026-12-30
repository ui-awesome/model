<?php

declare(strict_types=1);

namespace uiawesome\model\tests;

use PHPUnit\Framework\TestCase;
use uiawesome\model\exception\{InvalidValueException, MappingException};
use uiawesome\model\Violation;

/**
 * Unit tests for {@see Violation}.
 */
final class ViolationTest extends TestCase
{
    public function testMoveNestedViolationsBelowThePath(): void
    {
        $nested = new MappingException(
            [
                new Violation('', 'a'),
                new Violation('city', 'b', ['max' => 2])],
        );

        self::assertEquals(
            [
                new Violation('address', 'a'),
                new Violation('address.city', 'b', ['max' => 2]),
            ],
            Violation::fromException('address', $nested),
            'Paths must be joined.',
        );
    }

    public function testNestedViolationKeepsItsPathBelowTheObjectAsAWhole(): void
    {
        self::assertEquals(
            [new Violation('city', 'a')],
            Violation::fromException('', new MappingException([new Violation('city', 'a')])),
            'Path must have no separator.',
        );
    }

    public function testReplaceParametersInText(): void
    {
        self::assertSame(
            'From 1 to 2.5, not {other}.',
            (string) new Violation('', 'From {min} to {max}, not {other}.', ['min' => 1, 'max' => 2.5]),
            'Known names must be replaced.',
        );
    }

    public function testTakeMessageAndParametersOfTheException(): void
    {
        self::assertEquals(
            [new Violation('tip', 'In {currency}.', ['currency' => 'EUR'])],
            Violation::fromException('tip', new InvalidValueException('In {currency}.', ['currency' => 'EUR'])),
            'Message must stay a key for a translator.',
        );
    }
}
