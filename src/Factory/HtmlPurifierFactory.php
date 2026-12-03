<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Factory;

use HTMLPurifier;
use HTMLPurifier_Config;
use Psr\Container\ContainerInterface;

class HtmlPurifierFactory
{
    public function __invoke(ContainerInterface $container): HTMLPurifier
    {
        return new HTMLPurifier($container->get(HTMLPurifier_Config::class));
    }
}
