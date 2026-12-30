# Upgrade Guide

Each release lists first what every project has to do, then the cases that apply only to some projects. When upgrading
across several releases, apply them in order, oldest first.

## 0.3.0

### Every project (0.3.0)

1. Upgrade PHP to `8.4` or later. A project on PHP `8.3`, or one that keeps `BaseModel`, stays on `0.2.3`.

2. Update the package. `ui-awesome/form-model` is now part of it, so remove it from `composer.json` first:

   ```bash
   composer remove --no-update ui-awesome/form-model
   composer require ui-awesome/model:^0.3
   ```

3. Rename the namespaces in the imports of the project, here in `src` and `tests`:

   ```bash
   find src tests -name '*.php' -exec perl -pi -e 's/UIAwesome\\Model\\(Attribute|Exception)\b/uiawesome\\model\\\L$1/g; s/UIAwesome\\Model\b/uiawesome\\model/g' {} +
   ```

   | Before                        | After                         |
   | ----------------------------- | ----------------------------- |
   | `UIAwesome\Model\*`           | `uiawesome\model\*`           |
   | `UIAwesome\Model\Attribute\*` | `uiawesome\model\attribute\*` |
   | `UIAwesome\Model\Exception\*` | `uiawesome\model\exception\*` |

4. Replace each model with a plain class, and create its objects with a `Mapper`:

   ```php
   // before
   final class User extends BaseModel
   {
       #[MapFrom('user-email')]
       public string $email = '';

       #[DefaultValue('Guest')]
       public string $name = '';
   }

   $user = new User();
   $user->load(['User' => $data]);

   // after
   final readonly class User
   {
       public function __construct(
           #[Key('user-email')]
           public string $email,
           public string $name = 'Guest',
       ) {}
   }

   $user = new Mapper()->map(User::class, $data);
   ```

### Only if the project does one of these (0.3.0)

- **Calls the methods of a model, or uses its attributes.** Replace them:

  | Before                                        | After                                                        |
  | --------------------------------------------- | ------------------------------------------------------------ |
  | `load($data)`, `setValues($data)`             | `Mapper::map(User::class, $data)`                            |
  | `load($request, 'User')`                      | `FormFactory::create(User::class, 'User')->submit($request)` |
  | `getValue()`, `setValue()`, `has()`           | The properties of the object, or `Form::field($path)`        |
  | `getTypes()`, `getNames()`, `isType()`        | `Mapper::properties(User::class)`                            |
  | `toArray()`                                   | `Mapper::toArray($user)`                                     |
  | `toArray(exceptProperties: [...])`            | `array_diff_key()` on the result, or a private property      |
  | `getData()`, `isEmpty()`                      | The input that you passed                                    |
  | `add()`                                       | A declared property                                          |
  | `#[MapFrom]`                                  | `#[Key]`, which also names the key in `toArray()`            |
  | Automatic `snake_case` keys, `#[NoSnakeCase]` | `#[Key('snake_case')]` where the key differs                 |
  | `#[DefaultValue]`                             | The default of the parameter                                 |
  | `#[Cast]`, `CastValueInterface`               | An attribute that implements `CasterInterface`               |
  | `#[Timestamp]`                                | `DateTimeImmutable $createdAt = new DateTimeImmutable()`     |
  | `#[DoNotCollect]`                             | `private`, or `private(set)` to keep it readable             |

- **Uses `ui-awesome/form-model`.** Create a `Form` with `uiawesome\model\form\FormFactory`, and replace its API:

  | Before                                                    | After                                                |
  | --------------------------------------------------------- | ---------------------------------------------------- |
  | `BaseFormModel`                                           | A plain class, and `FormFactory::create()`           |
  | `#[Label]`, `#[Hint]`, `#[Placeholder]`                   | `#[Label('...', hint: '...', placeholder: '...')]`   |
  | `getLabel()`, `getHint()`, `getPlaceholder()`             | `Form::field($path)`: `label`, `hint`, `placeholder` |
  | `getLabels()`, `getHints()`, `getPlaceholders()`          | `#[Label]`                                           |
  | `getError()`, `getFirstError()`, `hasError()`             | `Form::field($path)->errors`                         |
  | `isValidated()`                                           | `Form::field($path)->valid`                          |
  | `getErrors()`, `getFirstErrors()`, `getErrorSummary()`    | `Form::errors()`                                     |
  | `addError()`, `setErrors()`                               | `Form::withError()`, which returns another form      |
  | `clearError()`                                            | The form that `fill()` or `submit()` returns         |
  | `getRules()`, `getRule()`                                 | `#[Range]`, value objects or `ValidatorInterface`    |
  | `#[FieldConfig]`, `getFieldConfig()`, `getFieldConfigs()` | The code or the theme that renders the field         |

- **Loads numbers or booleans as text.** `'2.9'` is an error for an `int`, and `'false'` is `false` for a `bool`.
- **Loads dates.** Pass them in ISO 8601, or set another format with `#[Date]`. A relative date such as `tomorrow` is an
  error.
- **Leaves out an input value, or passes an empty string.** Give the property a default or accept `null`. Otherwise it
  is an error.
- **Loads input into a private or `private(set)` property.** Make it public, or a parameter of the constructor.
- **Catches the exceptions of `load()` or `setValues()`.** Catch `uiawesome\model\exception\MappingException`. Its
  `violations` has every error, and no object is created.

## 0.2.0

### Every project (0.2.0)

1. Upgrade PHP to `8.3` or later, then update the package:

   ```bash
   composer require ui-awesome/model:^0.2
   ```

2. Rename the base class and the methods in the project:

   | Before                  | After         |
   | ----------------------- | ------------- |
   | `AbstractModel`         | `BaseModel`   |
   | `addProperty()`         | `add()`       |
   | `getProperties()`       | `getNames()`  |
   | `getPropertiesTypes()`  | `getTypes()`  |
   | `getPropertyValue()`    | `getValue()`  |
   | `hasProperty()`         | `has()`       |
   | `isPropertyType()`      | `isType()`    |
   | `setPropertiesValues()` | `setValues()` |
   | `setPropertyValue()`    | `setValue()`  |

### Only if the project does one of these (0.2.0)

- **Uses the named argument `exceptPropierties`.** Write `exceptProperties` in `toArray()`, and `except` in
  `setValues()`.
- **Excludes properties in `setValues()` by their snake_case name.** Write the name in camelCase.
- **Implements `ModelInterface`.** Rename the methods as above, and add `toArray()`.
- **Reads `getTypes()`.** A nullable property includes `null`.
- **Assigns text to a nullable property, or to a `DateTime` or `DateTimeImmutable`.** The text is converted to the type,
  and one that is not valid throws `InvalidArgumentException`.
- **Assigns text that is not a number to an `int` or a `float`.** It throws `TypeError` instead of storing `0`.
- **Assigns a `readonly` property twice.** The second assignment throws `InvalidArgumentException`.
- **Calls `toArray(snakeCase: true)` on properties in PascalCase.** Their keys no longer start with `_`.
- **Compares exception texts.** They changed; use the cases of `UIAwesome\Model\Exception\Message`.
