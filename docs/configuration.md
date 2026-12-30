# Configuration reference

## Overview

A class describes its own input. The mapper reads the class once, converts the input to the declared types and creates
the object, or reports every reason why it cannot. A form adds what a person needs: labels, the text as it was typed,
and the errors of each field.

## What a class declares

The mapper fills the parameters of the constructor, and then the public properties that the constructor does not take.
Any class works. A `final readonly` class with promoted parameters is the shortest one.

A missing key, `null` and an empty string all mean that the input has **no value**. The declaration decides what happens
then:

| Declaration             | Missing key   | `null` or `''` |
| ----------------------- | ------------- | -------------- |
| `string $a`             | error         | error          |
| `string\|null $a`       | `null`        | `null`         |
| `string $a = 'x'`       | default (`x`) | default (`x`)  |
| `string\|null $a = 'x'` | default (`x`) | `null`         |

PHP evaluates the defaults for every object, so `new DateTimeImmutable()` is a valid default.

A key that the class does not have is an error with the text `This field is not expected.`, so a wrong field name is
never lost. The key of a property that only the class can set, such as a computed one, is ignored.

## Types

| Declared type                                  | Input                                                   |
| ---------------------------------------------- | ------------------------------------------------------- |
| `string`                                       | Text, a number or a `Stringable` object                 |
| `int`                                          | A whole number in range; `'2.9'` and `'1e3'` are errors |
| `float`                                        | A finite number                                         |
| `bool`                                         | `1`, `0`, `true`, `false`, `yes`, `no`, `on`, `off`     |
| `array`                                        | An array, or a list with declared items and `#[ListOf]` |
| `mixed`, or no type                            | Any value, unchanged                                    |
| Backed enum                                    | The value of a case                                     |
| `DateTimeImmutable`, `DateTimeInterface`       | An ISO 8601 date, or the format of `#[Date]`            |
| Class whose constructor takes one value of PHP | That value: the class is a value object                 |
| Class whose constructor takes anything else    | An array of fields: the class is a nested object        |
| Interface, or class that input cannot create   | Only an object, such as an uploaded file                |

An object of the declared class is always valid input. No conversion loses data. A union such as `int|string` has no
conversion: declare one type, or use a caster.

Every item of a list needs a value: an item that is `null` or an empty string is an error at its key. A format of
`#[Date]` that ends with seconds also reads text without them, because a browser leaves out the seconds of a time on the
minute.

A class with parameters without a type counts as a class that input cannot create, because its constructor could not
check what a request sends.

A class with a single value is always a value object, even when you think of it as a group: the input of
`Preferences(bool $newsletter)` is that value, and its field is `preferences`.

## Attributes

Declare them on a promoted parameter, a parameter or a property. They live in `uiawesome\model\attribute`.

| Attribute                            | Effect                                                             |
| ------------------------------------ | ------------------------------------------------------------------ |
| `#[Key('vat-number')]`               | Names the input key, for reading and for writing                   |
| `#[Trim]`                            | Removes whitespace around the input first                          |
| `#[Date('Y-m-d')]`                   | Sets the format of a date, for reading and for writing             |
| `#[ListOf(LineItem::class)]`         | Declares the class, or the type of PHP, of the items of an array   |
| `#[Factory([Uuid::class, 'parse'])]` | Creates a value object with a static method, and writes it as text |
| `#[Range(min: 1, max: 99)]`          | Limits a number, the characters of a text or the items of a list   |
| `#[Label('Email', hint: '...')]`     | Sets the label, the hint and the placeholder of a field            |

`#[Factory]` also works on the class of the value object, and `#[Label]` on the cases of an enum.

## Value objects

A value object with a public property that has the name of its parameter, or with `__toString()`, needs no
configuration. Its constructor checks its rule, and rejects a value with an exception.

```php
final readonly class Quantity
{
    public function __construct(public int $units)
    {
        if ($units < 1) {
            throw new InvalidArgumentException('Order at least one unit.');
        }
    }
}
```

These exceptions become the error of the field:

- `InvalidValueException` of this package, whose message can have parameters:
  `new InvalidValueException('Order at least {min} units.', ['min' => 1])`.
- `InvalidArgumentException` and `DomainException`, with their message.
- `ValueError`, such as the one of `Status::from()`, with a general message.

Any other exception is a failure of the application and is not caught. An exception from the constructor of a nested
object, for example because a period ends before it starts, becomes an error of the object as a whole.

People read the message of these exceptions, so do not write internal details in it.

## Casters

A caster converts a value that has another input format. Write it as an attribute:

```php
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Separated implements CasterInterface
{
    public function cast(mixed $input): mixed
    {
        return is_array($input) ? $input : array_map(trim(...), explode(',', (string) $input));
    }

    public function uncast(mixed $value): mixed
    {
        return implode(', ', $value);
    }
}
```

For a class that you cannot change, register the caster by class or interface:

```php
$mapper = new Mapper([Money::class => new MoneyCaster('EUR')]);
```

## Constraints

A constraint checks a value after its conversion. Implement `ConstraintInterface` for a rule that several classes share:

```php
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Even implements ConstraintInterface
{
    public function check(mixed $value): void
    {
        if ($value % 2 !== 0) {
            throw new InvalidValueException('Use an even number.');
        }
    }
}
```

A rule of one kind of value belongs in a value object, and a rule that compares several values in the constructor of the
class. The first rule that a value breaks is the one that the field reports.

## Property hooks and visibility

- A `set` hook receives the value converted to the type of the property. When the hook accepts a union, such as
  `set(Money|string $value)`, it receives input of those types as it is, and the constraints check the value that the
  property stores, or that input when the property cannot be read.
- A `get` hook gives the value for `toArray()`. A property without a `set` hook or storage is never read from input.
- A virtual property with only a `set` hook is read from input, and does not appear in `toArray()`.
- Input never sets a property with `private(set)` or `protected(set)`. `toArray()` never contains a private one.

## Forms

`FormFactory` creates the forms. Configure one instance with the services of the application; requests can share it,
because the mapper keeps only the description of each class.

```php
$forms = new FormFactory(
    new Mapper([Money::class => new MoneyCaster('EUR')]),
    $validator,
    static fn(string $message, array $parameters): string => Yii::t('app', $message, $parameters),
);
```

| Method of `Form`                           | Result                                          |
| ------------------------------------------ | ----------------------------------------------- |
| `submit($_POST)`                           | Form with the input of the request              |
| `isValid()`                                | Whether the form received input without errors  |
| `data()`                                   | The typed object of a valid form                |
| `errors()`                                 | Every error, indexed by the path of its field   |
| `field('address.city')`                    | Everything that the markup of a field needs     |
| `fill($object)`, `fill(['name' => 'Ada'])` | Form with initial values                        |
| `withError('email', 'It is taken.')`       | Form with an error that only a service can find |

A form does not change: the methods return another form.

The class name without its namespace prefixes the names of the fields, such as `SignIn[email]`. Pass another name to
`create()`, or an empty string for no prefix. A request without that prefix is for another form, and `submit()` returns
the same form.

### Fields

`Field` holds the `name`, the label, the hint, the placeholder, the kind of control, whether a value is required, the
options of an enum, the constraints, the value and the errors. The kind of control comes from the type: `bool` suggests
a checkbox, an enum a choice, a number a number, and `#[Date('Y-m-d')]` a date. A date without a format has an offset,
which no control of HTML can edit, so it suggests a text.

`step` has the value of the HTML attribute with which a browser accepts every value of the type: `any` for a `float`,
`1` for a time or a date and time with seconds, and `null` for any other type, whose default already fits. An `int`
therefore accepts only whole numbers.

One control shows a list of enums or other single values, so the field of the list also has the errors of its items:
`field('ways')` has the error at `ways.0`. The items of a list of objects have fields of their own, such as
`items.0.sku`, and the errors stay there.

The value of a parameter with the attribute `#[SensitiveParameter]` of PHP is never given back, and its control is a
password.

A path has the names of the properties and the keys of the lists: `items.0.sku`. The names of the controls and `fill()`
use the input keys of `#[Key]`.

### Checkboxes and files

A browser sends nothing for a checkbox that is not checked, so give a `bool` the default `false`, and use `fill()` to
check it at first. A form that has only checkboxes needs another field, for example a hidden one, to be submitted.

Browsers send files apart from the other fields. Add their objects to the input before `submit()`.

### Validator

A validator receives the object after its input was converted. Connect the validator of a framework with
`ValidatorInterface`:

```php
final readonly class YiiValidator implements ValidatorInterface
{
    /**
     * @param array<class-string, list<array<mixed>>> $rules
     */
    public function __construct(private Mapper $mapper, private array $rules) {}

    public function validate(object $object): iterable
    {
        $model = DynamicModel::validateData($this->mapper->toArray($object), $this->rules[$object::class] ?? []);

        // The rules name the input keys, and a violation the property.
        $names = [];

        foreach ($this->mapper->properties($object::class) as $name => $property) {
            $names[$property->key] = $name;
        }

        foreach ($model->getErrors() as $attribute => $messages) {
            foreach ($messages as $message) {
                yield new Violation($names[$attribute] ?? $attribute, $message);
            }
        }
    }
}
```

### Translator

The translator receives each label, hint, placeholder, option and error. The English text is the key, and names in
braces are parameters, as in the translators of Yii and in ICU messages. `Reason` lists the texts of the package.

### Fields of other form models

Rendering needs only a `Field`. An application that already has form models creates it from them:

```php
function field(Model $model, string $attribute): Field
{
    return new Field(
        name: Html::getInputName($model, $attribute),
        label: $model->getAttributeLabel($attribute),
        hint: $model->getAttributeHint($attribute),
        required: $model->isAttributeRequired($attribute),
        value: $model->{$attribute},
        errors: $model->getErrors($attribute),
    );
}
```

Add `type: InputType::NUMBER` with `step: 'any'` for a number with decimals, because a browser accepts only whole
numbers without it.

## Next steps

- 💡 [Usage examples](examples.md)
- 🧪 [Testing guide](testing.md)
