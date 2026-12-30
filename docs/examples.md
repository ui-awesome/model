# Usage examples

Each example is complete: copy it to a file that loads the Composer autoloader.

## Order with every kind of value

A nested address, an enum, a list of items, a date, an amount with its own format, an optional value, a renamed key and
a computed property.

```php
<?php

declare(strict_types=1);

namespace App;

use Attribute;
use DateTimeImmutable;
use uiawesome\model\attribute\{Date, Key, Label, ListOf, Range};
use uiawesome\model\{CasterInterface, Mapper};
use uiawesome\model\exception\{InvalidValueException, MappingException};
use uiawesome\model\form\FormFactory;

enum Payment: string
{
    case CARD = 'card';
    #[Label('Bank transfer (two days)')]
    case TRANSFER = 'transfer';
}

final readonly class Money
{
    public function __construct(public int $cents, public string $currency) {}
}

#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class MoneyCaster implements CasterInterface
{
    public function __construct(private string $currency) {}

    public function cast(mixed $input): Money
    {
        if ($input instanceof Money && $input->currency === $this->currency) {
            return $input;
        }

        if (!is_string($input) || preg_match('/^\d+(\.\d\d)?$/D', $input) !== 1) {
            throw new InvalidValueException('Enter an amount in {currency}.', ['currency' => $this->currency]);
        }

        return new Money((int) round((float) $input * 100), $this->currency);
    }

    public function uncast(mixed $value): string
    {
        return number_format($value->cents / 100, 2, '.', '');
    }
}

final readonly class Address
{
    public function __construct(public string $street, public string $city, public string $country = 'PE') {}
}

final readonly class Item
{
    public function __construct(public string $sku, #[Range(min: 1, max: 99)] public int $quantity = 1) {}
}

final class Order
{
    public int $units {
        get => array_sum(array_column($this->items, 'quantity'));
    }

    public string $note = '' {
        set => trim($value);
    }

    /**
     * @param list<Item> $items
     */
    public function __construct(
        public readonly Address $address,
        public readonly Payment $payment,
        #[ListOf(Item::class)]
        public readonly array $items,
        #[Date('Y-m-d')]
        public readonly DateTimeImmutable $delivery,
        #[MoneyCaster('EUR')]
        public readonly Money $tip,
        #[Key('vat-number')]
        public readonly string|null $vatNumber = null,
    ) {}
}

$input = [
    'address' => ['street' => 'Main 1', 'city' => 'Lima'],
    'payment' => 'transfer',
    'items' => [['sku' => 'A-1', 'quantity' => '2'], ['sku' => 'B-2']],
    'delivery' => '2026-12-31',
    'tip' => '2.50',
    'vat-number' => '',
    'note' => ' Ring twice ',
];

$mapper = new Mapper();
$order = $mapper->map(Order::class, $input);

echo "{$order->payment->name}, {$order->units} units, tip of {$order->tip->cents} cents, note '{$order->note}'\n";
// TRANSFER, 3 units, tip of 250 cents, note 'Ring twice'

echo json_encode($mapper->toArray($order)), "\n";
// {"address":{"street":"Main 1","city":"Lima","country":"PE"},"payment":"transfer","items":[{"sku":"A-1","quantity":2},{"sku":"B-2","quantity":1}],"delivery":"2026-12-31","tip":"2.50","vat-number":null,"units":3,"note":"Ring twice"}

try {
    $mapper->map(
        Order::class,
        [
            'address' => ['street' => 'Main 1'],
            'payment' => 'cash',
            'items' => [['sku' => 'A-1'], ['sku' => '', 'quantity' => '0']],
            'delivery' => '2026-02-30',
            'tip' => 'some',
            'discount' => '100',
        ],
    );
} catch (MappingException $exception) {
    echo $exception->getMessage(), "\n";
    // address.city: This value is required.
    // payment: This value is not one of the options.
    // items.1.sku: This value is required.
    // items.1.quantity: This value must be at least 1.
    // delivery: This value must be a valid date.
    // tip: Enter an amount in EUR.
    // discount: This field is not expected.
}

$form = new FormFactory($mapper)->create(Order::class)->submit(['Order' => ['payment' => 'cash'] + $input]);
$field = $form->field('payment');

echo json_encode([$field->name, $field->type, $field->options, $field->value, $field->errors]), "\n";
// ["Order[payment]","select",{"card":"Card","transfer":"Bank transfer (two days)"},"cash",["This value is not one of the options."]]

echo $form->field('items.1.sku')->name;
// Order[items][1][sku]
```

## Edit an object

`fill()` shows the current values, and `submit()` creates another object from the whole form.

```php
<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use uiawesome\model\attribute\Date;
use uiawesome\model\form\FormFactory;

final readonly class Profile
{
    public function __construct(
        public string $name,
        #[Date('Y-m-d')]
        public DateTimeImmutable|null $birthday = null,
    ) {}
}

$profile = new Profile('Ada', new DateTimeImmutable('1815-12-10'));
$form = new FormFactory()->create(Profile::class)->fill($profile);

echo $form->field('birthday')->type->value, ' ', $form->field('birthday')->value, "\n";
// date 1815-12-10

$form = $form->submit(['Profile' => ['name' => 'Ada Lovelace', 'birthday' => '']]);

echo json_encode($form->data());
// {"name":"Ada Lovelace","birthday":null}
```

## Report an error that only a service can find

```php
<?php

declare(strict_types=1);

namespace App;

use uiawesome\model\form\FormFactory;

final readonly class SignIn
{
    public function __construct(public string $email, public string $password) {}
}

$form = new FormFactory()
    ->create(SignIn::class)
    ->submit(['SignIn' => ['email' => 'ada@example.com', 'password' => 'wrong']]);

if ($form->isValid() && $form->data()->password !== 's3cret') {
    $form = $form->withError('', 'Wrong email or password. {attempts} attempts left.', ['attempts' => 2]);
}

echo json_encode($form->errors());
// {"":["Wrong email or password. 2 attempts left."]}
```

## Compare two values

The constructor of the class is the place for a rule about several values.

```php
<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use uiawesome\model\attribute\Date;
use uiawesome\model\exception\{InvalidValueException, MappingException};
use uiawesome\model\Mapper;

final readonly class Period
{
    public function __construct(
        #[Date('Y-m-d')]
        public DateTimeImmutable $start,
        #[Date('Y-m-d')]
        public DateTimeImmutable $end,
    ) {
        if ($end < $start) {
            throw new InvalidValueException('The period must end after it starts.');
        }
    }
}

final readonly class Search
{
    public function __construct(public string $text, public Period $period) {}
}

try {
    new Mapper()->map(
        Search::class,
        ['text' => 'php', 'period' => ['start' => '2026-12-31', 'end' => '2026-01-01']],
    );
} catch (MappingException $exception) {
    echo $exception->getMessage();
    // period: The period must end after it starts.
}
```

## Next steps

- 📚 [Installation guide](installation.md)
- ⚙️ [Configuration reference](configuration.md)
- 🧪 [Testing guide](testing.md)
