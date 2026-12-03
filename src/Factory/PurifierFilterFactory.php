<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Factory;

use HTMLPurifier;
use Psr\Container\ContainerInterface;
use Soflomo\Purifier\PurifierFilter;

class PurifierFilterFactory
{
    /**
     * @param array<string, mixed>|null $options
     */
    public function __invoke(
        ContainerInterface $container,
        string $requestedName = PurifierFilter::class,
        ?array $options = null
    ): PurifierFilter {
        return new PurifierFilter($container->get(HTMLPurifier::class), $options);
    }
}
