<?php

declare(strict_types=1);

namespace uiawesome\model\tests\form;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use uiawesome\model\form\{FormFactory, InputType};
use uiawesome\model\tests\support\Appointment;

/**
 * Unit tests for {@see InputType}.
 */
final class InputTypeTest extends TestCase
{
    #[TestWith(['checkbox', InputType::CHECKBOX])]
    #[TestWith(['date', InputType::DATE])]
    #[TestWith(['dateTime', InputType::DATETIME_LOCAL])]
    #[TestWith(['dateTimeWithSeconds', InputType::DATETIME_LOCAL])]
    #[TestWith(['file', InputType::FILE])]
    #[TestWith(['float', InputType::NUMBER])]
    #[TestWith(['group', InputType::GROUP])]
    #[TestWith(['group.city', InputType::TEXT])]
    #[TestWith(['instant', InputType::TEXT])]
    #[TestWith(['integer', InputType::NUMBER])]
    #[TestWith(['month', InputType::MONTH])]
    #[TestWith(['numberInValueObject', InputType::NUMBER])]
    #[TestWith(['priorities', InputType::SELECT])]
    #[TestWith(['select', InputType::SELECT])]
    #[TestWith(['text', InputType::TEXT])]
    #[TestWith(['textInFactory', InputType::TEXT])]
    #[TestWith(['time', InputType::TIME])]
    #[TestWith(['timeWithSeconds', InputType::TIME])]
    public function testTypeOfThePropertySuggestsTheControl(string $path, InputType $expected): void
    {
        self::assertSame(
            $expected,
            new FormFactory()->create(Appointment::class)->field($path)->type,
            'Control must fit the type.',
        );
    }

    #[TestWith(['date', null])]
    #[TestWith(['dateTime', null])]
    #[TestWith(['dateTimeWithSeconds', '1'])]
    #[TestWith(['float', 'any'])]
    #[TestWith(['instant', null])]
    #[TestWith(['integer', null])]
    #[TestWith(['numberInValueObject', null])]
    #[TestWith(['ratioInValueObject', 'any'])]
    #[TestWith(['text', null])]
    #[TestWith(['time', null])]
    #[TestWith(['timeWithSeconds', '1'])]
    public function testTypeOfThePropertySuggestsTheStep(string $path, string|null $expected): void
    {
        self::assertSame(
            $expected,
            new FormFactory()->create(Appointment::class)->field($path)->step,
            'Browser must accept every value of the type.',
        );
    }
}
