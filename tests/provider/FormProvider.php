<?php

declare(strict_types=1);

namespace uiawesome\model\tests\provider;

/**
 * Data provider for {@see \uiawesome\model\tests\form\FormTest} test cases.
 */
final class FormProvider
{
    /**
     * @phpstan-return iterable<string, array{string}>
     */
    public static function unknownFields(): iterable
    {
        yield 'email.value' => ['email.value'];
        yield 'empty path' => [''];
        yield 'lines' => ['lines'];
        yield 'only a separator' => ['.'];
        yield 'vat-number' => ['vat-number'];
    }
}
