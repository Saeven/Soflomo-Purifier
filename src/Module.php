<?php

declare(strict_types=1);

namespace Soflomo\Purifier;

class Module
{
    public const VERSION = '2.0.0-dev';

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return include __DIR__ . '/../config/module.config.php';
    }
}
