<?php

declare(strict_types=1);

use PHPForge\CodingStandard\Linter;

return Linter::AUTO->rector(
    __DIR__,
    'benchmarks',
    'tally.php',
)->withImportNames(importDocBlockNames: false);
