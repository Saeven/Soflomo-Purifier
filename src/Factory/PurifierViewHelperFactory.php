<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Factory;

use HTMLPurifier;
use Psr\Container\ContainerInterface;
use Soflomo\Purifier\PurifierViewHelper;

class PurifierViewHelperFactory
{
    public function __invoke(ContainerInterface $container): PurifierViewHelper
    {
        return new PurifierViewHelper($container->get(HTMLPurifier::class));
    }
}
