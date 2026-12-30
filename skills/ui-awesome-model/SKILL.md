---
name: ui-awesome-model
description: Use when turning request, API or database input into typed PHP objects and value objects, or when building forms with labels, initial values and an error for each field, with ui-awesome/model. Not for database models, Yii ActiveRecord, HTML rendering or a framework validator.
license: BSD-3-Clause
---

# Create typed objects from input, and forms with field errors

## Resolve the actual package

Inspect the installed package path, reference and PHP constraint before choosing an API. This checkout requires PHP
^8.4. Releases before `0.3` have another API (`BaseModel`), and forms were in `ui-awesome/form-model`: check
`composer show ui-awesome/model` first. Start with `src/Mapper.php` and `src/form/Form.php`. Guides may be excluded from
Composer archives, so use the installed source and its PHPDoc.

## Choose the entry point

- `Mapper::map($class, $input)` creates an object or throws a `MappingException` with every violation.
  `Mapper::toArray($object)` gives the input back.
- `FormFactory::create($class)` creates a `Form`. `submit($request)`, `fill($object)` and `withError()` return another
  form; `isValid()`, `data()`, `errors()` and `field($path)` read it.
- `Field` is a plain object. Create it directly when an application has other form models.

## Declare the class

- Write a plain class, preferably `final readonly` with promoted parameters. Do not add a base class, an interface or
  methods for labels and rules.
- Put the rule of one value in a value object whose constructor throws `InvalidArgumentException`, `DomainException` or
  `InvalidValueException`. Put a rule about several values in the constructor of the class.
- Attributes are in `uiawesome\model\attribute`: `Key`, `Trim`, `Date`, `ListOf`, `Factory`, `Range` and `Label`.
- For another input format, implement `CasterInterface` as an attribute, or register it by class in `Mapper`.
- Connect a validator with `ValidatorInterface` and a translator with the closure of `FormFactory`. Do not add a
  dependency on a framework to the classes.

## Preserve package contracts

These behaviors are intended and tested. Do not "fix" them while working on something else.

- A missing key, `null` and an empty string mean no value. No value uses the default, or `null`, or is the error
  `This value is required.`. An explicit `null` or empty string on a nullable property with a default gives `null`.
- Keys that the class does not have are errors. The key of a property that input cannot set, such as a computed one, is
  ignored.
- A class whose constructor takes one parameter of type `string`, `int`, `float`, `bool` or `mixed` is a value object
  and its input is that value. Any other class is a nested object and its input is an array.
- A class with a parameter without a type, an interface and an abstract class accept only objects, so a request cannot
  configure a framework class such as an uploaded file.
- A type that cannot be converted, such as a union or a variadic parameter, throws a `LogicException` that names it.
- Exceptions other than the ones listed above and `ValueError` are not caught: a failed service is not a field error.
- `field()` never gives the value of a `#[SensitiveParameter]` back.
- `field()` of a list of single values has the errors of its items, because one control shows the list. For a list of
  objects, read the fields of each item.
- `step` of a field is `any` for a `float`, `1` for a time with seconds and `null` otherwise, also for an `int`.
- `submit()` returns the same form when the request has no input for its name.
- Item keys of a list only identify the errors. The object receives a list without them.

## Verify the result

Execute focused examples against the installed package: valid input, one error for each field, and a nested or list
error with its path. Report what was executed separately from what was only written. Encode field values when you write
markup by hand. Do not install dependencies or modify unrelated files without an authorized task.
