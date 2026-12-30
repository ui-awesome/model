<?php

declare(strict_types=1);

namespace uiawesome\model\tests\form;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, TestWith};
use PHPUnit\Framework\TestCase;
use uiawesome\model\attribute\Range;
use uiawesome\model\exception\Message;
use uiawesome\model\tests\provider\FormProvider;
use uiawesome\model\form\{Field, Form, FormFactory, InputType};
use uiawesome\model\{Mapper, Reason};
use uiawesome\model\tests\support\{
    Address,
    Basket,
    Email,
    Hooked,
    Objects,
    Order,
    Period,
    PeriodValidator,
    SignIn,
    Values,
    Vault,
};

use function strtoupper;

/**
 * Unit tests for {@see Form} and {@see FormFactory}.
 */
final class FormTest extends TestCase
{
    public function testErrorOfAServiceMakesAnotherForm(): void
    {
        $form = self::signIn(['email' => 'a@example.com', 'password' => 'x']);

        $rejected = $form->withError('', 'Wait {minutes} minutes.', ['minutes' => 5]);

        self::assertTrue(
            $form->isValid(),
            'Original form must not change.',
        );
        self::assertFalse(
            $rejected->isValid(),
            'Error must make the form invalid.',
        );
        self::assertSame(
            ['' => ['Wait 5 minutes.']],
            $rejected->errors(),
            'Error must belong to the form.',
        );
        self::assertFalse(
            new FormFactory()->create(SignIn::class)->withError('email', 'x')->isValid(),
            'Form without input must stay invalid.',
        );
    }

    public function testFieldHasEverythingThatItsMarkupNeeds(): void
    {
        $form = new FormFactory()->create(Order::class);

        self::assertEquals(
            new Field(
                name: 'Order[email]',
                label: 'Email address',
                hint: 'We send the receipt here.',
                placeholder: 'name@example.com',
                required: true,
            ),
            $form->field('email'),
            'Texts must come from the attribute.',
        );
        self::assertEquals(
            new Field(
                name: 'Order[priority]',
                label: 'Priority',
                type: InputType::SELECT,
                required: true,
                options: [1 => 'Can wait', 10 => 'Very High'],
            ),
            $form->field('priority'),
            'Options must come from the enum.',
        );
        self::assertEquals(
            new Field(
                name: 'Order[address][city]',
                label: 'City',
                required: true,
                constraints: [new Range(max: 20)],
            ),
            $form->field('address.city'),
            'Nested field must have its own declaration.',
        );
    }

    public function testFieldOfAListHasTheErrorsOfItsItems(): void
    {
        $form = new FormFactory()
            ->create(Objects::class)
            ->submit(
                [
                    'Objects' => [
                        'priorities' => [
                            '1',
                            '3',
                            '10',
                            '4',
                        ],
                    ],
                ],
            );

        $field = $form->field('priorities');

        self::assertSame(
            [
                'priorities.1' => [Reason::CHOICE->value],
                'priorities.3' => [Reason::CHOICE->value],
            ],
            $form->errors(),
            'Summary must keep the path of each item.',
        );
        self::assertSame(
            [
                Reason::CHOICE->value,
                Reason::CHOICE->value,
            ],
            $field->errors,
            'One control shows the list, so it must show the errors of the items.',
        );
        self::assertFalse(
            $field->valid,
            'Control with an item that is not valid must not be valid.',
        );
        self::assertSame(
            [],
            $form->field('priorities.0')->errors,
            'Valid item must have no errors.',
        );
        self::assertSame(
            ['Taken.'],
            $form->withError('priority', 'Taken.')->field('priority')->errors,
            'Field with a similar name must keep its own errors.',
        );
        self::assertSame(
            [
                Reason::CHOICE->value,
                Reason::CHOICE->value,
            ],
            $form->withError('prioritiesOfOthers', 'Taken.')->field('priorities')->errors,
            'Longer name must not count as an item.',
        );
    }

    public function testFieldOfAListOfObjectsLeavesTheErrorsToTheirFields(): void
    {
        $form = new FormFactory()
            ->create(Order::class)
            ->submit(
                [
                    'Order' => [
                        'address' => [],
                        'items' => [
                            [
                                'sku' => 'A',
                                'quantity' => 'x',
                            ],
                        ],
                    ],
                ],
            );

        self::assertSame(
            [],
            $form->field('items')->errors,
            'Each item has fields that show its errors.',
        );
        self::assertSame(
            [],
            $form->field('address')->errors,
            'Object has fields that show its errors.',
        );
        self::assertSame(
            [Reason::INTEGER->value],
            $form->field('items.0.quantity')->errors,
            'Field of the item must have its error.',
        );
    }

    public function testFieldOfAListUsesTheKeysOfTheInput(): void
    {
        $form = new FormFactory()
            ->create(Order::class)
            ->submit(
                [
                    'Order' => [
                        'items' => [
                            4 => [
                                'sku' => 'A',
                                'quantity' => 'x',
                            ],
                        ],
                        'tags' => ['php'],
                    ],
                ],
            );

        self::assertEquals(
            new Field(
                name: 'Order[items][4][quantity]',
                label: 'Quantity',
                type: InputType::NUMBER,
                constraints: [new Range(1, 99)],
                value: 'x',
                errors: [Reason::INTEGER->value],
            ),
            $form->field('items.4.quantity'),
            'Item must keep its key.',
        );
        self::assertSame(
            'php',
            $form->field('tags.0')->value,
            'Item without fields must have its value.',
        );
        self::assertSame(
            'Order[tags][0]',
            $form->field('tags.0')->name,
            'Item without fields must have a name.',
        );
        self::assertFalse(
            $form->field('tags.0')->multiple,
            'Item must be a single value.',
        );
        self::assertTrue(
            $form->field('tags')->multiple,
            'List must have several values.',
        );
        self::assertNull(
            $form->field('items.9.sku')->value,
            'Item without input must be empty.',
        );
    }

    public function testFieldWithAnotherInputKeyKeepsItsPath(): void
    {
        $form = new FormFactory()
            ->create(Order::class)
            ->submit(['Order' => ['vat-number' => ['x']]]);

        $field = $form->field('vatNumber');

        self::assertSame(
            'Order[vat-number]',
            $field->name,
            'Name must use the input key.',
        );
        self::assertSame(
            ['x'],
            $field->value,
            'Value must come from the input key.',
        );
        self::assertSame(
            [Reason::TEXT->value],
            $field->errors,
            'Error must use the property name.',
        );
    }

    public function testFillKeepsTheValuesOfOtherFields(): void
    {
        $form = new FormFactory()->create(Values::class);

        $filled = $form->fill(
            [
                'required' => 'a',
                'both' => 'b',
            ],
        );

        self::assertNull(
            $form->field('required')->value,
            'Original form must not change.',
        );
        self::assertSame(
            'a',
            $filled->field('required')->value,
            'Initial value must be shown.',
        );
        self::assertSame(
            'b',
            $filled->field('both')->value,
            'Initial value must replace the default.',
        );
        self::assertSame(
            'default',
            $filled->field('optional')->value,
            'Default must stay.',
        );
        self::assertFalse(
            $filled->isValid(),
            'Initial values are not a submission.',
        );
    }

    public function testFillWaitsForInputAgain(): void
    {
        $forms = new FormFactory();

        $invalid = $forms
            ->create(Values::class)
            ->submit(['Values' => ['optional' => 'a']])
            ->fill(['optional' => 'b']);
        $valid = $forms
            ->create(Values::class)
            ->submit(['Values' => ['required' => 'a']])
            ->fill(['required' => 'b']);

        self::assertSame(
            [],
            $invalid->errors(),
            'Errors of the earlier input must not stay.',
        );
        self::assertFalse(
            $valid->isValid(),
            'Object of the earlier input must not stay.',
        );
        self::assertFalse(
            $valid->field('required')->valid,
            'Value must not look checked.',
        );
    }

    public function testFillWithObjectToEditIt(): void
    {
        $period = new Period(
            new DateTimeImmutable('2026-01-01'),
            new DateTimeImmutable('2026-01-31'),
        );
        $form = new FormFactory()
            ->create(Period::class)
            ->fill($period);

        self::assertSame(
            '2026-01-31',
            $form->field('end')->value,
            'Date must have the format of its input.',
        );
        self::assertFalse(
            $form->field('end')->valid,
            'Value must not look checked.',
        );
    }

    public function testFormOfAClassWithHooksUsesTheTypesOfItsProperties(): void
    {
        $form = new FormFactory()->create(Hooked::class);

        self::assertSame(
            5,
            $form->field('quantity')->value,
            'Default must be shown.',
        );
        self::assertSame(
            [
                'cents' => null,
                'currency' => null,
            ],
            $form->field('amount')->value,
            'Nested fields.',
        );
        self::assertSame(
            InputType::SELECT,
            $form->field('amount.currency')->type,
            'Nested type must be known.',
        );
        self::assertSame(
            'Hooked[amount][currency]',
            $form->field('amount.currency')->name,
            'Nested name.',
        );
    }

    public function testFormWithoutInputHasTheDefaultsOfItsClass(): void
    {
        $form = new FormFactory()->create(Order::class);

        self::assertSame(
            'PE',
            $form->field('address.country')->value,
            'Nested default must be shown.',
        );
        self::assertNull(
            $form->field('address.city')->value,
            'Required value must be empty.',
        );
        self::assertSame(
            [],
            $form->field('tags')->value,
            'Default list must be shown.',
        );
        self::assertFalse(
            new FormFactory()->create(SignIn::class)->field('remember')->value,
            'Default must keep its type.',
        );
        self::assertFalse(
            $form->isValid(),
            'Form without input must not be valid.',
        );
        self::assertSame(
            [],
            $form->errors(),
            'Form without input must not have errors.',
        );
    }

    public function testFormWithoutNameReadsOnlyItsOwnKeys(): void
    {
        $form = new FormFactory()->create(Order::class, '');

        self::assertSame(
            $form,
            $form->submit(['_csrf' => 'x', 'vatNumber' => 'y']),
            'Request is not for this form.',
        );

        $submitted = $form->submit(
            [
                '_csrf' => 'x',
                'vat-number' => 'ES-1',
            ],
        );

        self::assertArrayNotHasKey(
            '_csrf',
            $submitted->errors(),
            'Other keys must be ignored.',
        );
        self::assertSame(
            'ES-1',
            $submitted->field('vatNumber')->value,
            'Own keys must be read.',
        );
        self::assertSame(
            'vat-number',
            $submitted->field('vatNumber')->name,
            'Name must have no prefix.',
        );
        self::assertSame(
            'address[city]',
            $submitted->field('address.city')->name,
            'Nested name must have brackets.',
        );
    }

    public function testHiddenInputOfAWriteOnlyPropertyHasAField(): void
    {
        $field = new FormFactory()
            ->create(Hooked::class)
            ->field('code');

        self::assertSame(
            'Hooked[new-code]',
            $field->name,
            'Property must be in the form.',
        );
        self::assertSame(
            'Access code',
            $field->label,
            'Label must come from the attribute.',
        );
        self::assertNull(
            $field->value,
            'Property must have no value.',
        );
    }

    public function testItemOfAListHasNoConstraintsOfTheList(): void
    {
        $form = new FormFactory()->create(Basket::class);

        self::assertEquals(
            [new Range(max: 3)],
            $form->field('numbers')->constraints,
            'List must keep its limit of items.',
        );
        self::assertSame(
            [],
            $form->field('numbers.0')->constraints,
            'Limit of items must not limit one item.',
        );
    }

    public function testSensitiveInputIsNeverGivenBack(): void
    {
        $form = self::signIn(
            [
                'email' => 'ada',
                'password' => 's3cret',
            ],
        );

        self::assertNull(
            $form->field('password')->value,
            'Password must not be in the markup.',
        );
        self::assertSame(
            InputType::PASSWORD,
            $form->field('password')->type,
            'Control must hide the text.',
        );
        self::assertSame(
            'ada',
            $form->field('email')->value,
            'Other input must be shown again.',
        );

        $nested = new FormFactory()
            ->create(Vault::class)
            ->fill(['address' => ['city' => 'Lima']])
            ->field('address.city');

        self::assertNull(
            $nested->value,
            'Value below a secret object must not be in the markup.',
        );
        self::assertSame(
            InputType::PASSWORD,
            $nested->type,
            'Control below a secret object must hide the text.',
        );
    }

    public function testSubmitInvalidInputAndCorrectIt(): void
    {
        $form = self::signIn(
            [
                'email' => 'ada',
                'password' => '',
            ],
        );

        self::assertFalse(
            $form->isValid(),
            'Input must be rejected.',
        );
        self::assertSame(
            [
                'email' => ['Enter a valid email address.'],
                'password' => ['This value is required.'],
            ],
            $form->errors(),
            'Every field must have its error.',
        );
        self::assertSame(
            ['Enter a valid email address.'],
            $form->field('email')->errors,
            'Field must have its error.',
        );
        self::assertFalse(
            $form->field('email')->valid,
            'Field with an error must not be valid.',
        );
        self::assertTrue(
            $form->field('remember')->valid,
            'Field without an error must be valid.',
        );

        $corrected = $form->submit(
            [
                'SignIn' => [
                    'email' => 'Ada@Example.com',
                    'password' => 'x',
                    'remember' => '1',
                ],
            ],
        );

        self::assertTrue(
            $corrected->isValid(),
            'Errors of the previous input must be gone.',
        );
        self::assertSame(
            [],
            $corrected->errors(),
            'Errors must be empty.',
        );
        self::assertEquals(
            new SignIn(new Email('ada@example.com'), 'x', true),
            $corrected->data(),
            'Object.',
        );
        self::assertFalse(
            $corrected->submit(['SignIn' => ['email' => 'x']])->isValid(),
            'Object must be forgotten.',
        );
        self::assertTrue(
            $corrected->isValid(),
            'Another submission must not change the form.',
        );
        self::assertTrue(
            $corrected->isValid(),
            'Another submission must not change the form.',
        );
    }

    /**
     * @param array<string, mixed> $request
     */
    #[TestWith([[]])]
    #[TestWith([['Search' => ['email' => 'x']]])]
    #[TestWith([['SignIn' => 'x']])]
    #[TestWith([['SignIn' => []]])]
    public function testSubmitRequestForAnotherFormChangesNothing(array $request): void
    {
        $form = new FormFactory()->create(SignIn::class);

        self::assertSame(
            $form,
            $form->submit($request),
            'Form must stay without input.',
        );
    }

    #[DataProviderExternal(FormProvider::class, 'unknownFields')]
    public function testThrowInvalidArgumentExceptionForUnknownField(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            Message::FIELD_NOT_FOUND->getMessage(Order::class, $path),
        );

        new FormFactory()->create(Order::class)->field($path);
    }

    public function testThrowLogicExceptionWhenDataHasAnErrorOfAService(): void
    {
        $form = self::signIn(['email' => 'a@example.com', 'password' => 'x'])->withError('email', 'Unknown.');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::FORM_NOT_VALID->getMessage(SignIn::class),
        );

        $form->data();
    }

    public function testThrowLogicExceptionWhenDataIsMissing(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::FORM_NOT_VALID->getMessage(SignIn::class),
        );

        new FormFactory()->create(SignIn::class)->data();
    }

    public function testTranslatorReceivesEveryTextWithItsParameters(): void
    {
        $texts = [];

        $forms = new FormFactory(
            translator: static function (string $message, array $parameters) use (&$texts): string {
                $texts[$message] = $parameters;

                return strtoupper($message);
            },
        );

        $form = $forms
            ->create(Address::class)
            ->submit(['Address' => ['city' => 'A city with a long name']]);

        self::assertSame(
            [
                strtoupper(Reason::REQUIRED->value),
                'MAIN 1',
                'STREET',
                '',
            ],
            [
                ...$form->withError('', Reason::REQUIRED->value)->errors()[''] ?? [],
                $form->field('street')->placeholder,
                $form->field('street')->label,
                $form->field('street')->hint,
            ],
            'Texts must be translated.',
        );
        self::assertSame(
            [strtoupper(Reason::MAX_LENGTH->value)],
            $form->field('city')->errors,
            'Error of the field must be translated.',
        );
        self::assertSame(
            ['max' => 20],
            $texts[Reason::MAX_LENGTH->value] ?? null,
            'Parameters must be given.',
        );
        self::assertArrayNotHasKey(
            '',
            $texts,
            'Empty text must not be translated.',
        );
        self::assertSame(
            [
                1 => 'CAN WAIT',
                10 => 'VERY HIGH',
            ],
            $forms->create(Order::class)->field('priority')->options,
            'Options must be translated.',
        );
        self::assertSame(
            strtoupper(Reason::REQUIRED->value),
            $form->errors()['street'][0] ?? null,
            'Summary must be translated.',
        );
    }

    public function testValidatorOfTheApplicationChecksTheObject(): void
    {
        $forms = new FormFactory(new Mapper(), new PeriodValidator());

        $form = $forms->create(Period::class, 'period');

        $invalid = $form->submit(
            [
                'period' => [
                    'start' => '2025-01-01',
                    'end' => '2026-01-01',
                ],
            ],
        );

        self::assertSame(
            [
                'start' => ['Choose a date of 2026.'],
                '' => ['Choose another period.'],
            ],
            $invalid->errors(),
            'Violations must become errors.',
        );
        self::assertFalse(
            $invalid->isValid(),
            'Object must be rejected.',
        );
        self::assertTrue(
            $form->submit(['period' => ['start' => '2026-01-01', 'end' => '2026-01-01']])->isValid(),
            'Object must be accepted.',
        );
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return Form<SignIn>
     */
    private static function signIn(array $input): Form
    {
        return new FormFactory()->create(SignIn::class)->submit(['SignIn' => $input]);
    }
}
