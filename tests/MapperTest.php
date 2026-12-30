<?php

declare(strict_types=1);

namespace uiawesome\model\tests;

use Countable;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\Attributes\{DataProviderExternal, TestWith};
use PHPUnit\Framework\TestCase;
use RuntimeException;
use uiawesome\model\attribute\Key;
use uiawesome\model\exception\{MappingException, Message};
use uiawesome\model\{Mapper, Property, Reason};
use uiawesome\model\tests\provider\MapperProvider;
use uiawesome\model\tests\support\{
    Address,
    Basket,
    Currency,
    Email,
    Hooked,
    Legacy,
    LineItem,
    Money,
    MoneyCaster,
    Objects,
    Order,
    Period,
    Plain,
    Priority,
    Scaled,
    Scalars,
    Shelf,
    SignIn,
    Slug,
    Values,
};
use uiawesome\model\Violation;

use function array_column;
use function array_map;
use function explode;
use function get_object_vars;

/**
 * Unit tests for {@see Mapper} and the casters that it chooses from the declaration of a class.
 *
 * {@see MapperProvider} for test case data providers.
 */
final class MapperTest extends TestCase
{
    /**
     * Valid input for {@see Order}.
     */
    private const array ORDER = [
        'email' => 'Ada@Example.com',
        'address' => [
            'street' => 'Main 1',
            'city' => 'Lima',
        ],
        'priority' => '10',
        'period' => [
            'start' => '2026-03-01',
            'end' => '2026-03-31',
        ],
        'tip' => '2.50',
        'items' => [
            3 => [
                'sku' => 'A-1',
                'quantity' => '2',
            ],
            7 => ['sku' => 'B-2'],
        ],
        'tags' => ['php', 'yii2'],
        'vat-number' => 'ES-1',
        'reference' => '  ab-1 ',
    ];

    /**
     * @param array<string, mixed> $input
     * @param array<string, string|null> $expected
     */
    #[DataProviderExternal(MapperProvider::class, 'absentValues')]
    public function testAbsentValueUsesTheDeclarationOfTheProperty(array $input, array $expected): void
    {
        $mapper = new Mapper();

        self::assertSame(
            $expected,
            $mapper->toArray($mapper->map(Values::class, $input)),
            'Values must match.',
        );
    }

    /**
     * @param array<string, string> $input
     */
    #[TestWith([['people' => '3'], 'people: Use an even number.'])]
    #[TestWith([['people' => '0'], 'people: This value must be at least 1.'])]
    #[TestWith([['size' => '3'], 'size: Use an even number.'])]
    public function testCheckEveryConstraint(array $input, string $message): void
    {
        self::assertCount(
            2,
            new Mapper()->properties(Basket::class)['people']->constraints ?? [],
            'Attributes are read once.',
        );

        $this->expectException(MappingException::class);
        $this->expectExceptionMessage(
            $message,
        );

        new Mapper()->map(Basket::class, $input);
    }

    public function testConstraintOfAHookReadsTheValueAfterEveryAssignment(): void
    {
        self::assertSame(
            10,
            new Mapper()->map(Scaled::class, ['amount' => '5', 'factor' => 2])->amount,
            'Hook must read a property that is declared after its own.',
        );
    }

    #[DataProviderExternal(MapperProvider::class, 'scalars')]
    public function testConvertScalar(string $property, mixed $input, mixed $expected): void
    {
        $mapper = new Mapper();

        $output = $mapper->toArray($mapper->map(Scalars::class, [$property => $input]));

        self::assertSame(
            $expected,
            $output[$property] ?? null,
            'Value and type must match.',
        );
    }

    /**
     * @param list<Priority>|object $expected
     */
    #[DataProviderExternal(MapperProvider::class, 'objects')]
    public function testCreateObjectAndGiveItsInputBack(
        string $property,
        mixed $input,
        array|object $expected,
        mixed $output,
    ): void {
        $mapper = new Mapper();

        $object = $mapper->map(Objects::class, [$property => $input]);

        self::assertEquals(
            $expected,
            get_object_vars($object)[$property] ?? null,
            'Value must match.',
        );
        self::assertSame(
            $output,
            $mapper->toArray($object)[$property] ?? null,
            'Input must match.',
        );
    }

    public function testDefaultObjectIsNewForEveryObject(): void
    {
        $object = new class {
            public function __construct(public DateTimeImmutable $at = new DateTimeImmutable()) {}
        };
        $mapper = new Mapper();

        self::assertNotSame(
            $mapper->map($object::class, [])->at,
            $mapper->map($object::class, [])->at,
            'PHP must evaluate the default again.',
        );
    }

    public function testHookGetsOtherInputConverted(): void
    {
        $object = new Mapper()->map(
            Hooked::class,
            [
                'amount' => [
                    'cents' => '5',
                    'currency' => 'eur',
                ],
                'quantity' => 7,
                'title' => 'a',
                'words' => ['one'],
            ],
        );

        self::assertEquals(
            new Money(5, Currency::EUR),
            $object->amount,
            'Array must become the declared type.',
        );
        self::assertSame(
            7,
            $object->quantity,
            'Number must stay.',
        );
        self::assertSame(
            ['one'],
            $object->words,
            'List must stay.',
        );
    }

    public function testHookGetsTheInputThatOnlyItAccepts(): void
    {
        $object = new Mapper()->map(
            Hooked::class,
            [
                'amount' => '250',
                'at' => '2026-03-01',
                'new-code' => 'abc',
                'labels' => ['a'],
                'quantity' => '12',
                'title' => 'Title',
                'words' => ' one two ',
            ],
        );

        self::assertEquals(
            new Money(250, Currency::PEN),
            $object->amount,
            'Hook must get the text.',
        );
        self::assertEquals(
            new DateTimeImmutable('2026-03-01'),
            $object->at,
            'Hook must get a date.',
        );
        self::assertSame(
            'hash of abc',
            $object->hash,
            'Virtual property must be set.',
        );
        self::assertSame(
            12,
            $object->quantity,
            'Hook must get the number as text.',
        );
        self::assertSame(
            [
                'one',
                'two',
            ],
            $object->words,
            'Hook must get the text of the list.',
        );
    }

    public function testInputOfAClassWithoutConstructorKeepsItsDefaults(): void
    {
        $mapper = new Mapper();

        $object = $mapper->map(
            Hooked::class,
            [
                'amount' => '1',
                'title' => 'a',
                'quantity' => '',
                'at' => null,
            ],
        );

        self::assertSame(
            [
                'amount' => [
                    'cents' => 1,
                    'currency' => 'pen',
                ],
                'at' => null,
                'counter' => 0,
                'guarded' => 0,
                'hash' => '',
                'labels' => [],
                'quantity' => 5,
                'summary' => '5 units',
                'title' => 'a',
                'words' => [],
            ],
            $mapper->toArray($object),
            'Write-only and static properties must stay out.',
        );
    }

    public function testMapOrderAndGiveItsInputBack(): void
    {
        $mapper = new Mapper();

        $order = $mapper->map(Order::class, self::ORDER);

        self::assertEquals(
            new Email('ada@example.com'),
            $order->email,
            'Value object must be created.',
        );
        self::assertEquals(
            new Address('Main 1', 'Lima'),
            $order->address,
            'Nested default must apply.',
        );
        self::assertSame(
            Priority::VERY_HIGH,
            $order->priority,
            'Text must select the case.',
        );
        self::assertEquals(
            new Money(250, Currency::EUR),
            $order->tip,
            'Attribute must convert the amount.',
        );
        self::assertEquals(
            [
                new LineItem('A-1', 2),
                new LineItem('B-2'),
            ],
            $order->items,
            'Items must be a list without the keys of the input.',
        );
        self::assertSame(
            'ES-1',
            $order->vatNumber,
            'Input key must be read.',
        );
        self::assertSame(
            'AB-1',
            $order->reference,
            'Hook must get the trimmed text.',
        );

        $input = $mapper->toArray($order);

        self::assertSame(
            [
                'email' => 'ada@example.com',
                'address' => [
                    'street' => 'Main 1',
                    'city' => 'Lima',
                    'country' => 'PE',
                ],
                'priority' => 10,
                'period' => [
                    'start' => '2026-03-01',
                    'end' => '2026-03-31',
                ],
                'tip' => '2.50',
                'items' => [
                    [
                        'sku' => 'A-1',
                        'quantity' => 2,
                    ],
                    [
                        'sku' => 'B-2',
                        'quantity' => 1,
                    ],
                ],
                'tags' => ['php', 'yii2'],
                'vat-number' => 'ES-1',
                'lines' => 2,
                'reference' => 'AB-1',
            ],
            $input,
            'Every value must be a scalar or an array.',
        );
        self::assertEquals(
            $order,
            $mapper->map(Order::class, $input),
            'Round trip must give an equal object.',
        );
    }

    public function testParameterThatIsNotAPropertyIsReadFromInput(): void
    {
        $mapper = new Mapper();

        $object = $mapper->map(
            Plain::class,
            [
                'heading' => ' About ',
                'token' => 't',
                'secret' => 's',
            ],
        );

        self::assertEquals(
            new Slug('About'),
            $object->title,
            'Attributes of both declarations must apply.',
        );
        self::assertSame(
            'T s',
            $object->reveal(),
            'Private values must be set.',
        );
        self::assertSame(
            ['heading' => 'about'],
            $mapper->toArray($object),
            'Private values must stay out.',
        );
    }

    public function testPropertiesAreReadOnce(): void
    {
        $mapper = new Mapper();

        self::assertSame(
            $mapper->properties(SignIn::class),
            $mapper->properties(SignIn::class),
            'Description must be kept.',
        );
        self::assertSame(
            [
                'email' => true,
                'password' => true,
                'remember' => false,
            ],
            array_map(static fn(Property $property): bool => $property->required, $mapper->properties(SignIn::class)),
            'Property without default must be required.',
        );
    }

    public function testReadOnlyPropertyIsKnownButNotAssigned(): void
    {
        $order = new Mapper()->map(Order::class, ['lines' => '99'] + self::ORDER);

        self::assertSame(2, $order->lines, 'Computed value must win.');
    }

    public function testRegisteredCasterConvertsAClass(): void
    {
        $mapper = new Mapper([Money::class => new MoneyCaster(Currency::PEN)]);

        $object = $mapper->map(
            Objects::class,
            [
                'money' => '1.05',
                'email' => 'a@example.com',
            ],
        );

        self::assertEquals(
            new Money(105, Currency::PEN),
            $object->money,
            'Registered caster must be used.',
        );
        self::assertEquals(
            new Email('a@example.com'),
            $object->email,
            'Other classes must keep their caster.',
        );
        self::assertSame(
            '1.05',
            $mapper->toArray($object)['money'] ?? null,
            'Registered caster must give the input back.',
        );
    }

    public function testRegisteredCasterConvertsAnInterface(): void
    {
        $caster = new MoneyCaster(Currency::EUR);
        $properties = new Mapper([Countable::class => $caster])->properties(Objects::class);

        self::assertSame(
            $caster,
            $properties['interface']->input ?? null,
            'Interface must select the caster.',
        );
    }

    public function testRejectUnionType(): void
    {
        $object = new class {
            public int|string $id = 1;
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::TYPE_NOT_SUPPORTED->getMessage('string|int', $object::class),
        );

        new Mapper()->map($object::class, []);
    }

    public function testRejectVariadicParameter(): void
    {
        $object = new class {
            /**
             * @var array<string>
             */
            public array $names;

            public function __construct(string ...$names)
            {
                $this->names = $names;
            }
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::TYPE_NOT_SUPPORTED->getMessage('...$names', $object::class),
        );

        new Mapper()->map($object::class, []);
    }

    public function testReportEveryViolationOfAnOrder(): void
    {
        try {
            new Mapper()->map(
                Order::class,
                [
                    'email' => 'ada',
                    'address' => [
                        'street' => '',
                        'city' => 'A city with a very long name',
                        'zip' => '1',
                    ],
                    'period' => [
                        'start' => '2026-03-31',
                        'end' => '2026-03-01',
                    ],
                    'tip' => 'much',
                    'items' => [
                        ['sku' => 'A'],
                        4 => [
                            'sku' => 'B',
                            'quantity' => '0',
                        ],
                        6 => 'C',
                    ],
                    'isAdmin' => '1',
                    0 => 'x',
                ],
            );
            self::fail('Input must be rejected.');
        } catch (MappingException $exception) {
            self::assertSame(
                [
                    'email: Enter a valid email address.',
                    'address.street: This value is required.',
                    'address.city: This value must have at most 20 characters.',
                    'address.zip: This field is not expected.',
                    'priority: This value is required.',
                    'period: The end must be after 2026-03-31.',
                    'tip: Enter an amount in EUR.',
                    'items.4.quantity: This value must be at least 1.',
                    'items.6: This value must be a group of fields.',
                    'isAdmin: This field is not expected.',
                    '0: This field is not expected.',
                ],
                explode("\n", $exception->getMessage()),
                'Every violation must have its path.',
            );
            self::assertSame(
                ['start' => '2026-03-31'],
                array_column($exception->violations, 'parameters', 'path')['period'] ?? null,
                'Parameters must be kept for a translator.',
            );
        }
    }

    public function testThrowLogicExceptionForDuplicateInputKey(): void
    {
        $object = new class {
            public string $name = '';

            #[Key('name')]
            public string $title = '';
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::DUPLICATE_KEY->getMessage($object::class),
        );

        new Mapper()->map($object::class, []);
    }

    public function testThrowLogicExceptionForNestedClassThatIsNotSupported(): void
    {
        $object = new class (new Values('a', null)) {
            public function __construct(public object $values) {}
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            Message::TYPE_NOT_SUPPORTED->getMessage('object', $object::class),
        );

        new Mapper()->map($object::class, ['values' => []]);
    }

    #[DataProviderExternal(MapperProvider::class, 'unreadable')]
    public function testThrowLogicExceptionWhenValueObjectHidesItsValue(Objects $object): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            "' needs a public property '",
        );

        new Mapper()->toArray($object);
    }

    public function testThrowMappingExceptionForEveryListItemWithoutValue(): void
    {
        $required = Reason::REQUIRED->value;

        $this->expectException(MappingException::class);
        $this->expectExceptionMessage(
            "books.1: {$required}\nbooks.2: {$required}",
        );

        new Mapper()->map(
            Shelf::class,
            [
                'books' => [
                    'a',
                    '',
                    null,
                ],
            ],
        );
    }

    #[DataProviderExternal(MapperProvider::class, 'invalidObjects')]
    public function testThrowMappingExceptionForInvalidObject(
        string $property,
        mixed $input,
        Reason|string $expected,
    ): void {
        $this->expectExceptionObject(self::rejection($property, $expected));

        new Mapper()->map(Objects::class, [$property => $input]);
    }

    #[DataProviderExternal(MapperProvider::class, 'invalidScalars')]
    public function testThrowMappingExceptionForInvalidScalar(string $property, mixed $input, Reason $expected): void
    {
        $this->expectExceptionObject(self::rejection($property, $expected));

        new Mapper()->map(Scalars::class, [$property => $input]);
    }

    /**
     * @param array<string, string> $input
     */
    #[TestWith([['quantity' => '101'], 'quantity: This value must be at most 100.'])]
    #[TestWith([['pin' => '123'], 'pin: This value must have at least 4 characters.'])]
    public function testThrowMappingExceptionWhenConstraintRejectsWhatAHookReceives(array $input, string $message): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage(
            $message,
        );

        new Mapper()->map(
            Hooked::class,
            [
                'amount' => '1',
                'title' => 'a',
                ...$input,
            ],
        );
    }

    public function testThrowMappingExceptionWhenConstructorRejectsItsValues(): void
    {
        $this->expectExceptionObject(self::rejection('', 'The end must be after 2026-01-02.'));

        new Mapper()->map(
            Period::class,
            [
                'start' => '2026-01-02',
                'end' => '2026-01-01',
            ],
        );
    }

    public function testThrowMappingExceptionWhenHookRejectsItsValue(): void
    {
        $this->expectExceptionObject(self::rejection('quantity', 'Use digits.'));

        new Mapper()->map(
            Hooked::class,
            [
                'amount' => '1',
                'title' => 'a',
                'quantity' => '2.9',
            ],
        );
    }

    public function testThrowMappingExceptionWhenRequiredPropertyIsMissing(): void
    {
        try {
            new Mapper()->map(Hooked::class, ['title' => ' ']);

            self::fail(
                'Input must be rejected.',
            );
        } catch (MappingException $exception) {
            self::assertSame(
                'amount: This value is required.',
                $exception->getMessage(),
                'Only trimmed text is empty.',
            );
        }
    }

    public function testThrowRuntimeExceptionWhenConstructorFailsForAnotherReason(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            "Service is down for 'a'.",
        );

        new Mapper()->map(Objects::class, ['failure' => 'a']);
    }

    public function testTrimmedTextWithoutCharactersHasNoValue(): void
    {
        $this->expectExceptionObject(self::rejection('title', Reason::REQUIRED));

        new Mapper()->map(Plain::class, ['heading' => " \n"]);
    }

    public function testUntypedParameterOfTheRequestedClassKeepsItsInput(): void
    {
        self::assertSame(
            ['a' => '1'],
            new Mapper()->map(Legacy::class, ['config' => ['a' => '1']])->config,
            'Input must stay.',
        );
    }

    #[TestWith(['counter'])]
    #[TestWith(['guarded'])]
    #[TestWith(['hash'])]
    #[TestWith(['summary'])]
    public function testVisibilityDecidesWhatInputCanSet(string $property): void
    {
        $description = new Mapper()->properties(Hooked::class)[$property] ?? null;

        self::assertNotNull(
            $description,
            'Property must be known.',
        );
        self::assertNull(
            $description->input,
            'Input must not reach the property.',
        );
        self::assertNotNull(
            $description->output,
            'Property must be readable.',
        );
    }

    public function testWriteOnlyPropertyHasNoOutput(): void
    {
        $property = new Mapper()->properties(Hooked::class)['code'] ?? null;

        self::assertNotNull(
            $property,
            'Property must be known.',
        );
        self::assertNull(
            $property->output,
            'Property must not be readable.',
        );
        self::assertNotNull(
            $property->input,
            'Input must set the property.',
        );
        self::assertFalse(
            $property->required,
            'Property without storage must be optional.',
        );
    }

    private static function rejection(string $path, Reason|string $message): MappingException
    {
        $violation = new Violation($path, $message instanceof Reason ? $message->value : $message);

        return new MappingException([$violation]);
    }
}
