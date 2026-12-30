<?php

declare(strict_types=1);

use Tally\Configuration;

/**
 * Tally counts instructions, estimated cycles and memory under CodSpeed's Valgrind, so the numbers do not depend on
 * the speed of the machine. OPcache is enabled in shared memory and JIT disabled, as in a typical production setup.
 *
 * OPcache also caches files modified less than two seconds ago, because CI checks out the base commit right before
 * counting it, and a file cache configured in a local php.ini is turned off, because a script loaded from it counts
 * differently from one compiled in the same process.
 *
 * The benchmarks commit no expected numbers: counts taken on one machine do not transfer to another. CI measures the
 * base commit and the head commit on the same runner, and the local workflow in docs/testing.md does the same.
 */
return Configuration::create()
    ->withPaths([__DIR__ . '/benchmarks/tally'])
    ->withIniEntries(
        [
            'memory_limit=512M',
            'opcache.enable_cli=1',
            'opcache.file_cache=',
            'opcache.file_cache_only=0',
            'opcache.file_update_protection=0',
            'opcache.jit=disable',
        ],
    );
