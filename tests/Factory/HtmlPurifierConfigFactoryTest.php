<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Test\Factory;

use FilesystemIterator;
use HTMLPurifier_AttrDef_Enum;
use HTMLPurifier_AttrDef_HTML_Bool;
use HTMLPurifier_Config;
use HTMLPurifier_HTMLDefinition;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Soflomo\Purifier\Factory\HtmlPurifierConfigFactory;
use Soflomo\Purifier\Test\Asset\StandaloneMock;

use function class_exists;
use function glob;
use function is_dir;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * @covers \Soflomo\Purifier\Factory\HtmlPurifierConfigFactory
 */
final class HtmlPurifierConfigFactoryTest extends TestCase
{
    private HtmlPurifierConfigFactory $factory;

    private ?string $cacheDir = null;

    protected function setUp(): void
    {
        $this->factory = new HtmlPurifierConfigFactory();
    }

    protected function tearDown(): void
    {
        if ($this->cacheDir === null || ! is_dir($this->cacheDir)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->cacheDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->cacheDir);
    }

    public function testWorksWithoutConfigService(): void
    {
        $config = ($this->factory)(new ServiceManager());

        self::assertInstanceOf(HTMLPurifier_Config::class, $config);
    }

    public function testWorksWithoutModuleConfig(): void
    {
        $config = ($this->factory)($this->containerWithConfig([]));

        self::assertInstanceOf(HTMLPurifier_Config::class, $config);
    }

    public function testAppliesPurifierConfig(): void
    {
        $config = ($this->factory)($this->containerWithConfig([
            'soflomo_purifier' => [
                'config' => ['HTML.Doctype' => 'HTML 4.01 Strict'],
            ],
        ]));

        self::assertSame('HTML 4.01 Strict', $config->get('HTML.Doctype'));
    }

    public function testStandaloneFileInclusion(): void
    {
        ($this->factory)($this->containerWithConfig([
            'soflomo_purifier' => [
                'standalone'      => true,
                'standalone_path' => __DIR__ . '/../_files/StandaloneMock.php',
            ],
        ]));

        self::assertTrue(class_exists(StandaloneMock::class, false));
    }

    public function testThrowsIfStandaloneFileNotFound(): void
    {
        $container = $this->containerWithConfig([
            'soflomo_purifier' => [
                'standalone'      => true,
                'standalone_path' => 'bogus',
            ],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Could not find standalone purifier file');

        ($this->factory)($container);
    }

    public function testThrowsIfStandalonePathIsMissing(): void
    {
        $container = $this->containerWithConfig(['soflomo_purifier' => ['standalone' => true]]);

        $this->expectException(RuntimeException::class);

        ($this->factory)($container);
    }

    public function testCanSetSingleDefinitionInsideConfig(): void
    {
        $validValues = ['foo', 'bar', 'baz', 'bat'];

        $purifierConfig = ($this->factory)($this->containerWithConfig([
            'soflomo_purifier' => [
                'standalone' => false,
                'config'     => [
                    'HTML.DefinitionID'    => 'custom definitions',
                    'Cache.DefinitionImpl' => null,
                    'definitions'          => [
                        'HTML' => [
                            'addAttribute' => ['a', 'foo', new HTMLPurifier_AttrDef_Enum($validValues)],
                        ],
                    ],
                ],
            ],
        ]));

        $definition = $purifierConfig->getDefinition('HTML');
        self::assertInstanceOf(HTMLPurifier_HTMLDefinition::class, $definition);

        $attribute = $definition->info['a']->attr['foo'];
        self::assertInstanceOf(HTMLPurifier_AttrDef_Enum::class, $attribute);
        foreach ($validValues as $value) {
            self::assertArrayHasKey($value, $attribute->valid_values);
        }
    }

    public function testCanSetMultipleDefinitionsInsideConfig(): void
    {
        $purifierConfig = ($this->factory)($this->containerWithConfig([
            'soflomo_purifier' => [
                'config' => [
                    'HTML.DefinitionID'    => 'custom definitions',
                    'Cache.DefinitionImpl' => null,
                    'definitions'          => [
                        'HTML' => [
                            'addAttribute' => [
                                ['a', 'foo', new HTMLPurifier_AttrDef_Enum(['x'])],
                                ['span', 'bar', 'Bool'],
                            ],
                        ],
                    ],
                ],
            ],
        ]));

        $definition = $purifierConfig->getDefinition('HTML');
        self::assertInstanceOf(HTMLPurifier_AttrDef_Enum::class, $definition->info['a']->attr['foo']);
        self::assertInstanceOf(HTMLPurifier_AttrDef_HTML_Bool::class, $definition->info['span']->attr['bar']);
    }

    public function testCanUseDefinitionsAsTopLevelModuleKey(): void
    {
        $purifierConfig = ($this->factory)($this->containerWithConfig([
            'soflomo_purifier' => [
                'config'      => [
                    'HTML.DefinitionID'    => 'custom definitions',
                    'Cache.DefinitionImpl' => null,
                ],
                'definitions' => [
                    'HTML' => [
                        'addAttribute' => [
                            ['a', 'bar', 'Bool'],
                            ['span', 'bar', 'Bool'],
                            ['div', 'bar', 'Bool'],
                        ],
                    ],
                ],
            ],
        ]));

        $definition = $purifierConfig->getDefinition('HTML');
        foreach (['a', 'span', 'div'] as $element) {
            self::assertInstanceOf(HTMLPurifier_AttrDef_HTML_Bool::class, $definition->info[$element]->attr['bar']);
        }
    }

    public function testSingleInvocationWithArbitraryArgumentCount(): void
    {
        // addElement takes 4+ arguments; the previous implementation only recognised 3-argument invocations
        $purifierConfig = HtmlPurifierConfigFactory::createConfig(
            [
                'HTML.DefinitionID'    => 'custom elements',
                'Cache.DefinitionImpl' => null,
            ],
            [
                'HTML' => [
                    'addElement' => ['section', 'Block', 'Flow', 'Common', ['data-x' => 'Text']],
                ],
            ]
        );

        $definition = $purifierConfig->getDefinition('HTML');
        self::assertArrayHasKey('section', $definition->info);
        self::assertArrayHasKey('data-x', $definition->info['section']->attr);
    }

    public function testEmptyDefinitionsKeyInConfigIsIgnored(): void
    {
        $purifierConfig = HtmlPurifierConfigFactory::createConfig(['definitions' => []]);

        self::assertInstanceOf(HTMLPurifier_Config::class, $purifierConfig);
    }

    public function testCachedDefinitionsAreReusedAndNotRebuilt(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/soflomo-purifier-' . uniqid();
        mkdir($this->cacheDir);

        $moduleConfig = [
            'soflomo_purifier' => [
                'config'      => [
                    'HTML.DefinitionID'    => 'cached definitions',
                    'Cache.SerializerPath' => $this->cacheDir,
                ],
                'definitions' => [
                    'HTML' => [
                        'addAttribute' => ['a', 'foo', new HTMLPurifier_AttrDef_Enum(['asd'])],
                    ],
                ],
            ],
        ];

        // warm up the cache
        ($this->factory)($this->containerWithConfig($moduleConfig))->getDefinition('HTML');
        self::assertNotEmpty(glob($this->cacheDir . '/HTML/*'));

        // the definition is now cached: the factory must skip customization and still serve it
        $purifierConfig = ($this->factory)($this->containerWithConfig($moduleConfig));
        self::assertInstanceOf(
            HTMLPurifier_AttrDef_Enum::class,
            $purifierConfig->getDefinition('HTML')->info['a']->attr['foo']
        );

        // the cached definition is served even when definitions are no longer configured
        unset($moduleConfig['soflomo_purifier']['definitions']);
        $purifierConfig = ($this->factory)($this->containerWithConfig($moduleConfig));
        self::assertInstanceOf(
            HTMLPurifier_AttrDef_Enum::class,
            $purifierConfig->getDefinition('HTML')->info['a']->attr['foo']
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function containerWithConfig(array $config): ServiceManager
    {
        return new ServiceManager(['services' => ['config' => $config]]);
    }
}
