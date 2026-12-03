<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Factory;

use HTMLPurifier_Config;
use HTMLPurifier_Exception;
use Psr\Container\ContainerInterface;
use RuntimeException;

use function array_values;
use function file_exists;
use function is_array;

class HtmlPurifierConfigFactory
{
    public function __invoke(ContainerInterface $container): HTMLPurifier_Config
    {
        $configService = $container->has('config') ? $container->get('config') : [];
        $moduleConfig  = $configService['soflomo_purifier'] ?? [];

        if (! empty($moduleConfig['standalone'])) {
            $standalonePath = $moduleConfig['standalone_path'] ?? '';
            if (! file_exists($standalonePath)) {
                throw new RuntimeException('Could not find standalone purifier file');
            }

            include_once $standalonePath;
        }

        return self::createConfig(
            $moduleConfig['config'] ?? [],
            $moduleConfig['definitions'] ?? []
        );
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, array<string, array<mixed>>> $definitions
     * @throws HTMLPurifier_Exception
     */
    public static function createConfig(array $config, array $definitions = []): HTMLPurifier_Config
    {
        if (! empty($config['definitions'])) {
            $definitions = $config['definitions'];
        }
        unset($config['definitions']);

        $purifierConfig = HTMLPurifier_Config::create($config);

        foreach ($definitions as $type => $methods) {
            $definition = $purifierConfig->getDefinition($type, true, true);

            if (! $definition) {
                // definition is already cached, nothing to customize
                continue;
            }

            foreach ($methods as $method => $invocations) {
                foreach (self::normalizeInvocations($invocations) as $args) {
                    $definition->$method(...array_values($args));
                }
            }
        }

        return $purifierConfig;
    }

    /**
     * Definitions may be written as a single invocation (['a', 'target', 'Enum#_blank'])
     * or as a list of invocations ([['a', 'target', 'Text'], ['span', 'foo', 'Bool']]).
     * Normalizes both forms into a list of argument arrays.
     *
     * @param array<mixed> $invocations
     * @return array<array<mixed>>
     */
    private static function normalizeInvocations(array $invocations): array
    {
        foreach ($invocations as $invocation) {
            if (! is_array($invocation)) {
                return [$invocations];
            }
        }

        return $invocations;
    }
}
