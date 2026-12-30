<?php

declare(strict_types=1);

namespace uiawesome\model\tests\provider;

use uiawesome\model\form\{InputType};

/**
 * Data provider for {@see \uiawesome\model\tests\form\InputTypeTest} test cases.
 */
final class InputTypeProvider
{
    /**
     * @phpstan-return iterable<string, array{string, InputType}>
     */
    public static function controls(): iterable
    {
        yield 'checkbox' => [
            'checkbox',
            InputType::CHECKBOX,
        ];
        yield 'date' => [
            'date',
            InputType::DATE,
        ];
        yield 'dateTime' => [
            'dateTime',
            InputType::DATETIME_LOCAL,
        ];
        yield 'dateTimeWithSeconds' => [
            'dateTimeWithSeconds',
            InputType::DATETIME_LOCAL,
        ];
        yield 'file' => [
            'file',
            InputType::FILE,
        ];
        yield 'float' => [
            'float',
            InputType::NUMBER,
        ];
        yield 'group' => [
            'group',
            InputType::GROUP,
        ];
        yield 'group.city' => [
            'group.city',
            InputType::TEXT,
        ];
        yield 'instant' => [
            'instant',
            InputType::TEXT,
        ];
        yield 'integer' => [
            'integer',
            InputType::NUMBER,
        ];
        yield 'month' => [
            'month',
            InputType::MONTH,
        ];
        yield 'numberInValueObject' => [
            'numberInValueObject',
            InputType::NUMBER,
        ];
        yield 'priorities' => [
            'priorities',
            InputType::SELECT,
        ];
        yield 'select' => [
            'select',
            InputType::SELECT,
        ];
        yield 'text' => [
            'text',
            InputType::TEXT,
        ];
        yield 'textInFactory' => [
            'textInFactory',
            InputType::TEXT,
        ];
        yield 'time' => [
            'time',
            InputType::TIME,
        ];
        yield 'timeWithSeconds' => [
            'timeWithSeconds',
            InputType::TIME,
        ];
    }

    /**
     * @phpstan-return iterable<string, array{string, string|null}>
     */
    public static function steps(): iterable
    {
        yield 'date' => [
            'date',
            null,
        ];
        yield 'dateTime' => [
            'dateTime',
            null,
        ];
        yield 'dateTimeWithSeconds' => [
            'dateTimeWithSeconds',
            '1',
        ];
        yield 'float' => [
            'float',
            'any',
        ];
        yield 'instant' => [
            'instant',
            null,
        ];
        yield 'integer' => [
            'integer',
            null,
        ];
        yield 'numberInValueObject' => [
            'numberInValueObject',
            null,
        ];
        yield 'ratioInValueObject' => [
            'ratioInValueObject',
            'any',
        ];
        yield 'text' => [
            'text',
            null,
        ];
        yield 'time' => [
            'time',
            null,
        ];
        yield 'timeWithSeconds' => [
            'timeWithSeconds',
            '1',
        ];
    }
}
