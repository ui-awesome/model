<!-- markdownlint-disable MD041 -->
<p align="center">
    <a href="https://github.com/ui-awesome/model" target="_blank">
        <img src="https://raw.githubusercontent.com/ui-awesome/.github/refs/heads/main/logo/ui_awesome.png" alt="UI Awesome" width="25%">
    </a>
    <h1 align="center">Model for PHP</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/ui-awesome/model/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/model/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/ui-awesome/model" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/ui-awesome/model.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/ui-awesome/model/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fui-awesome%2Fmodel%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/ui-awesome/model/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/ui-awesome/model/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Typed objects and value objects from input data, and the forms that edit them</strong><br>
    <em>Plain classes, value objects, enums, dates, nested lists, and an error for each field</em>
</p>

## Features

<picture>
    <source media="(max-width: 767px)" srcset="https://raw.githubusercontent.com/ui-awesome/model/main/docs/svgs/features-mobile.svg">
    <img src="https://raw.githubusercontent.com/ui-awesome/model/main/docs/svgs/features.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Installation

```bash
composer require ui-awesome/model:^0.3
```

The package requires PHP `8.4` or later.

## Quick start

Write the class that your code wants to receive. Its constructor says what the input must have, and a value object
checks its own rule. The form gives you either that object or an error for each field.

```php
<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use SensitiveParameter;
use uiawesome\model\attribute\Label;
use uiawesome\model\form\FormFactory;

final readonly class Email
{
    public function __construct(public string $value)
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
    }
}

final readonly class SignIn
{
    public function __construct(
        #[Label('Email address', placeholder: 'name@example.com')]
        public Email $email,
        #[SensitiveParameter]
        public string $password,
        public bool $remember = false,
    ) {}
}

$form = new FormFactory()->create(SignIn::class);

// The person forgot the password and the domain of the address.
$rejected = $form->submit(['SignIn' => ['email' => 'ada', 'password' => '']]);

foreach ($rejected->errors() as $field => $errors) {
    echo "{$field}: {$errors[0]}\n";
    // email: Enter a valid email address.
    // password: This value is required.
}

$email = $rejected->field('email');

echo "<label>{$email->label}</label> <input name=\"{$email->name}\" value=\"{$email->value}\">\n";
// <label>Email address</label> <input name="SignIn[email]" value="ada">

$accepted = $form->submit(['SignIn' => ['email' => 'ada@example.com', 'password' => 's3cret']]);

if ($accepted->isValid()) {
    echo $accepted->data()->email->value;
    // ada@example.com
}
```

The markup above shows where each value goes. Encode the values, or render the field with a package that does.

## Map input without a form

`Mapper` does the same for an API request, a queue message or a database row, and gives the input back.

```php
<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use uiawesome\model\attribute\{Date, ListOf};
use uiawesome\model\exception\MappingException;
use uiawesome\model\Mapper;

enum Status: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
}

final readonly class Post
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public string $title,
        #[Date('Y-m-d')]
        public DateTimeImmutable $day,
        public Status $status = Status::DRAFT,
        #[ListOf('string')]
        public array $tags = [],
    ) {}
}

$mapper = new Mapper();
$post = $mapper->map(Post::class, ['title' => 'Hello', 'day' => '2026-12-31', 'status' => 'published']);

echo $post->status->name;
// PUBLISHED

echo json_encode($mapper->toArray($post));
// {"title":"Hello","day":"2026-12-31","status":"published","tags":[]}

try {
    $mapper->map(Post::class, ['title' => 'Hello', 'day' => '2026-02-30', 'author' => 'Ada']);
} catch (MappingException $exception) {
    echo $exception->getMessage();
    // day: This value must be a valid date.
    // author: This field is not expected.
}
```

## Benchmark

[![Tally](https://img.shields.io/github/actions/workflow/status/ui-awesome/model/benchmark.yml?style=for-the-badge&label=Tally&logo=github)](https://github.com/ui-awesome/model/actions/workflows/benchmark.yml)
[![PHPBench](https://img.shields.io/github/actions/workflow/status/ui-awesome/model/benchmark.yml?style=for-the-badge&label=PHPBench&logo=github)](https://github.com/ui-awesome/model/actions/workflows/benchmark.yml)

Version `0.3.0`, measured alone. It ran on one Ryzen 5 5600X with PHP `8.6.0`, OPcache enabled and JIT disabled. Time is
the PHPBench mode of ten iterations; instructions are counted by Tally under Valgrind and do not depend on the load of
the machine.

| Workload                                          | Time (µs) | Instructions |   Memory |
| ------------------------------------------------- | --------: | -----------: | -------: |
| 20 orders with 4 lines, mapped and converted back |     228.8 |      2.069 M |  6.7 KiB |
| First order of a new mapper                       |      51.0 |      367.9 K |  9.8 KiB |
| Order rejected with 6 errors                      |      24.4 |      256.0 K | 32.4 KiB |
| Form with 4 lines, 19 fields read                 |      36.1 |      354.9 K |  1.1 KiB |

Each row is one batch, and the time is for the whole batch. There is no comparison with `0.2.3`, because `0.3.0`
replaces its model classes with a mapper and the old version cannot run these cases. See the
[methodology and results](https://github.com/ui-awesome/model/blob/main/docs/benchmark.md) for what the cases do and
what the numbers do not show.

## Documentation

For detailed configuration options and advanced usage.

- 📚 [Installation guide](https://github.com/ui-awesome/model/blob/main/docs/installation.md)
- ⚙️ [Configuration reference](https://github.com/ui-awesome/model/blob/main/docs/configuration.md)
- 💡 [Usage examples](https://github.com/ui-awesome/model/blob/main/docs/examples.md)
- 🧪 [Testing guide](https://github.com/ui-awesome/model/blob/main/docs/testing.md)
- 📊 [Benchmark](https://github.com/ui-awesome/model/blob/main/docs/benchmark.md)
- 🔄 [Upgrade guide](UPGRADE.md)

The guides and the [API reference](https://yii2-framework.github.io/docs/extensions/model/reference/) generated from the
PHPDoc in `src/` are published at <https://yii2-framework.github.io/docs/extensions/model/>.

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://github.com/yii2-framework/docs/blob/main/src/content/docs/project/ai-agents.md) covers skill
installation, client setup and verification.

- 🤖 [`ui-awesome-model` skill](https://github.com/ui-awesome/model/blob/main/docs/agents.md): typed objects and value
  objects from input, casters, constraints, forms and field errors.

See the [repository guides](#documentation), the [skill source](skills/ui-awesome-model/SKILL.md), the source PHPDoc and
the [changelog](CHANGELOG.md). This package does not depend on a framework, and it is not a database model.

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.4-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.4/en.php)
[![Latest Stable Version](https://img.shields.io/packagist/v/ui-awesome/model.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/ui-awesome/model)
[![Total Downloads](https://img.shields.io/packagist/dt/ui-awesome/model.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/ui-awesome/model)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/ui-awesome/model/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/ui-awesome/model/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/ui-awesome/model/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F773929534%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/773929534?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/ui-awesome/model/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/ui-awesome/model)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/ui-awesome/model/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/ui-awesome/model/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
