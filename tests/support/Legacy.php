<?php

declare(strict_types=1);

namespace uiawesome\model\tests\support;

/**
 * Stub class of a framework that configures itself from an array without types.
 */
final readonly class Legacy
{
    /**
     * @var array<array-key, mixed>
     */
    public array $config;

    /**
     * @param mixed $config
     */
    public function __construct($config = [])
    {
        $this->config = (array) $config;
    }
}
