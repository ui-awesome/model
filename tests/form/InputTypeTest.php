<?php

declare(strict_types=1);

namespace uiawesome\model\tests\form;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use uiawesome\model\tests\provider\InputTypeProvider;
use uiawesome\model\form\{FormFactory, InputType};
use uiawesome\model\tests\support\Appointment;

/**
 * Unit tests for {@see InputType}.
 */
final class InputTypeTest extends TestCase
{
    #[DataProviderExternal(InputTypeProvider::class, 'controls')]
    public function testTypeOfThePropertySuggestsTheControl(string $path, InputType $expected): void
    {
        self::assertSame(
            $expected,
            new FormFactory()->create(Appointment::class)->field($path)->type,
            'Control must fit the type.',
        );
    }

    #[DataProviderExternal(InputTypeProvider::class, 'steps')]
    public function testTypeOfThePropertySuggestsTheStep(string $path, string|null $expected): void
    {
        self::assertSame(
            $expected,
            new FormFactory()->create(Appointment::class)->field($path)->step,
            'Browser must accept every value of the type.',
        );
    }
}
