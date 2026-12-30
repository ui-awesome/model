<?php

declare(strict_types=1);

namespace uiawesome\model\tests\provider;

use ArrayObject;
use DateTimeImmutable;
use stdClass;
use uiawesome\model\Reason;
use uiawesome\model\tests\support\{
    Address,
    Currency,
    CurrencyCode,
    Email,
    Legacy,
    Money,
    Objects,
    Priority,
    Quantity,
    Secret,
    Nickname,
    Shelf,
    Slug,
    Uuid,
};

use const PHP_INT_MAX;

/**
 * Data provider for {@see \uiawesome\model\tests\MapperTest} test cases.
 *
 * Provides input with the value or the message that it gives.
 */
final class MapperProvider
{
    /**
     * @phpstan-return iterable<string, array{array<string, mixed>, array<string, string|null>}>
     */
    public static function absentValues(): iterable
    {
        yield 'every key is missing but the required one' => [
            ['required' => 'a'],
            [
                'required' => 'a',
                'nullable' => null,
                'optional' => 'default',
                'both' => 'default',
            ],
        ];
        yield 'null' => [
            [
                'required' => 'a',
                'nullable' => null,
                'optional' => null,
                'both' => null,
            ],
            [
                'required' => 'a',
                'nullable' => null,
                'optional' => 'default',
                'both' => null,
            ],
        ];
        yield 'empty text' => [
            [
                'required' => 'a',
                'nullable' => '',
                'optional' => '',
                'both' => '',
            ],
            [
                'required' => 'a',
                'nullable' => null,
                'optional' => 'default',
                'both' => null,
            ],
        ];
        yield 'zero is a value' => [
            [
                'required' => '0',
                'nullable' => '0',
                'optional' => '0',
                'both' => '0',
            ],
            [
                'required' => '0',
                'nullable' => '0',
                'optional' => '0',
                'both' => '0',
            ],
        ];
    }

    /**
     * @phpstan-return iterable<string, array{string, mixed, Reason|string}>
     */
    public static function invalidObjects(): iterable
    {
        yield 'code that an enum inside a value object does not have' => [
            'code',
            'usd',
            Reason::INVALID,
        ];
        yield 'date as a number' => [
            'date',
            20_260_101,
            Reason::DATE,
        ];
        yield 'email that the value object rejects' => [
            'email',
            'ada',
            'Enter a valid email address.',
        ];
        yield 'email as an array' => [
            'email',
            ['value' => 'ada@example.com'],
            Reason::TEXT,
        ];
        yield 'enum value as an array' => [
            'priority',
            [1],
            Reason::CHOICE,
        ];
        yield 'enum value with a zero' => [
            'priority',
            '01',
            Reason::CHOICE,
        ];
        yield 'enum value that does not exist' => [
            'priority',
            '2',
            Reason::CHOICE,
        ];
        yield 'enum of another class' => [
            'priority',
            Currency::EUR,
            Reason::CHOICE,
        ];
        yield 'factory that rejects' => [
            'uuid',
            'x',
            'Bad ID.',
        ];
        yield 'factory with a number' => [
            'uuid',
            12_345_678,
            Reason::TEXT,
        ];
        yield 'interface from text' => [
            'interface',
            'a',
            Reason::INVALID,
        ];
        yield 'list as text' => [
            'priorities',
            '1',
            Reason::LIST,
        ];
        yield 'nested object as text' => [
            'address',
            'Main 1',
            Reason::GROUP,
        ];
        yield 'nested object of another class' => [
            'address',
            new stdClass(),
            Reason::GROUP,
        ];
        yield 'object that takes untyped input' => [
            'legacy',
            ['config' => 'x'],
            Reason::INVALID,
        ];
        yield 'value object that rejects without a message' => [
            'quantity',
            '0',
            Reason::INVALID,
        ];
        yield 'value object with input of another type' => [
            'quantity',
            'many',
            Reason::INTEGER,
        ];
    }

    /**
     * @phpstan-return iterable<string, array{string, mixed, Reason}>
     */
    public static function invalidScalars(): iterable
    {
        yield 'array from text' => [
            'array',
            'a',
            Reason::LIST,
        ];
        yield 'bool from a list' => [
            'bool',
            ['1'],
            Reason::BOOLEAN,
        ];
        yield 'bool from another word' => [
            'bool',
            'maybe',
            Reason::BOOLEAN,
        ];
        yield 'float from an infinite number' => [
            'float',
            '1e999',
            Reason::NUMBER,
        ];
        yield 'float from text' => [
            'float',
            '9,5',
            Reason::NUMBER,
        ];
        yield 'int from a decimal' => [
            'int',
            '2.9',
            Reason::INTEGER,
        ];
        yield 'int from a number out of range' => [
            'int',
            '9223372036854775808',
            Reason::INTEGER,
        ];
        yield 'int from text' => [
            'int',
            '12a',
            Reason::INTEGER,
        ];
        yield 'int from true' => [
            'int',
            true,
            Reason::INTEGER,
        ];
        yield 'string from a list' => [
            'string',
            ['a'],
            Reason::TEXT,
        ];
        yield 'string from true' => [
            'string',
            true,
            Reason::TEXT,
        ];
    }

    /**
     * @phpstan-return iterable<string, array{string, mixed, object|list<Priority>, mixed}>
     */
    public static function objects(): iterable
    {
        $address = new Address('Main 1', 'Lima');
        $date = new DateTimeImmutable('2026-03-01T10:00:00+00:00');
        $file = new ArrayObject([1, 2]);
        $legacy = new Legacy(['a' => 1]);
        $money = new Money(250, Currency::EUR);

        yield 'enum' => [
            'priority',
            '10',
            Priority::VERY_HIGH,
            10,
        ];
        yield 'enum as a case' => [
            'priority',
            Priority::LOW,
            Priority::LOW,
            1,
        ];
        yield 'factory of the class' => [
            'uuidOfClass',
            '0123abcd',
            Uuid::fromString('0123abcd'),
            '0123abcd',
        ];
        yield 'factory of the property' => [
            'uuid',
            '0123abcd',
            Uuid::fromString('0123abcd'),
            '0123abcd',
        ];
        yield 'factory with a value object' => [
            'uuid',
            Uuid::fromString('0123abcd'),
            Uuid::fromString('0123abcd'),
            '0123abcd',
        ];
        yield 'interface with an object' => [
            'interface',
            $file,
            $file,
            $file,
        ];
        yield 'date behind an interface' => [
            'date',
            '2026-03-01T10:00:00Z',
            $date,
            '2026-03-01T10:00:00+00:00',
        ];
        yield 'legacy class with an object' => [
            'legacy',
            $legacy,
            $legacy,
            $legacy,
        ];
        yield 'list of enums' => [
            'priorities',
            [
                '1',
                10,
            ],
            [
                Priority::LOW,
                Priority::VERY_HIGH,
            ],
            [
                1,
                10,
            ],
        ];
        yield 'nested object' => [
            'address',
            [
                'street' => 'Main 1',
                'city' => 'Lima',
            ],
            $address,
            [
                'street' => 'Main 1',
                'city' => 'Lima',
                'country' => 'PE',
            ],
        ];
        yield 'nested object as an object' => [
            'address',
            $address,
            $address,
            [
                'street' => 'Main 1',
                'city' => 'Lima',
                'country' => 'PE',
            ],
        ];
        yield 'nested object with two values' => [
            'money',
            [
                'cents' => '250',
                'currency' => 'eur',
            ],
            $money,
            [
                'cents' => 250,
                'currency' => 'eur',
            ],
        ];
        yield 'nested object with one list' => [
            'shelf',
            [
                'books' => [
                    'a',
                    'b',
                ],
            ],
            new Shelf(['a', 'b']),
            [
                'books' => [
                    'a',
                    'b',
                ],
            ],
        ];
        yield 'value object' => [
            'email',
            'Ada@Example.com',
            new Email('ada@example.com'),
            'ada@example.com',
        ];
        yield 'value object as an object' => [
            'email',
            new Email('a@example.com'),
            new Email('a@example.com'),
            'a@example.com',
        ];
        yield 'value object as text' => [
            'slug',
            'About',
            new Slug('About'),
            'about',
        ];
        yield 'value object of a nullable value' => [
            'nickname',
            'Ada',
            new Nickname('Ada'),
            'Ada',
        ];
        yield 'value object of a number' => [
            'quantity',
            '3',
            new Quantity(3),
            3,
        ];
    }

    /**
     * @phpstan-return iterable<string, array{string, mixed, mixed}>
     */
    public static function scalars(): iterable
    {
        yield 'array' => [
            'array',
            ['a' => ['b']],
            ['a' => ['b']],
        ];
        yield 'bool from 0' => [
            'bool',
            '0',
            false,
        ];
        yield 'bool from 1' => [
            'bool',
            '1',
            true,
        ];
        yield 'bool from a word' => [
            'bool',
            'no',
            false,
        ];
        yield 'bool from false' => [
            'bool',
            false,
            false,
        ];
        yield 'bool from on' => [
            'bool',
            'on',
            true,
        ];
        yield 'bool from the text false' => [
            'bool',
            'false',
            false,
        ];
        yield 'float from a whole number' => [
            'float',
            9,
            9.0,
        ];
        yield 'float from text' => [
            'float',
            '9.5',
            9.5,
        ];
        yield 'int' => [
            'int',
            7,
            7,
        ];
        yield 'int from text' => [
            'int',
            '-12',
            -12,
        ];
        yield 'int from text with leading zeros' => [
            'int',
            '007',
            7,
        ];
        yield 'int from the largest number' => [
            'int',
            '9223372036854775807',
            PHP_INT_MAX,
        ];
        yield 'mixed' => [
            'mixed',
            ['a'],
            ['a'],
        ];
        yield 'string' => [
            'string',
            ' a ',
            ' a ',
        ];
        yield 'string from a decimal' => [
            'string',
            1.5,
            '1.5',
        ];
        yield 'string from a number' => [
            'string',
            15_001,
            '15001',
        ];
        yield 'string from an object' => [
            'string',
            new Slug('A'),
            'a',
        ];
    }

    /**
     * @phpstan-return iterable<string, array{Objects}>
     */
    public static function unreadable(): iterable
    {
        yield 'private value' => [new Objects(secret: new Secret('x'))];
        yield 'private value below another object' => [new Objects(parent: new Objects(secret: new Secret('x')))];
        yield 'value with another name' => [new Objects(code: new CurrencyCode('eur'))];
    }
}
