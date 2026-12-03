<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Test;

use HTMLPurifier;
use HTMLPurifier_Config;
use Laminas\InputFilter\InputFilter;
use Laminas\Mvc\Application;
use PHPUnit\Framework\TestCase;
use Soflomo\Purifier\Module;
use Soflomo\Purifier\PurifierFilter;
use Soflomo\Purifier\PurifierViewHelper;

/**
 * @covers \Soflomo\Purifier\Module
 * @covers \Soflomo\Purifier\Factory\HtmlPurifierConfigFactory
 * @covers \Soflomo\Purifier\Factory\HtmlPurifierFactory
 * @covers \Soflomo\Purifier\Factory\PurifierFilterFactory
 * @covers \Soflomo\Purifier\Factory\PurifierViewHelperFactory
 * @covers \Soflomo\Purifier\PurifierFilter
 * @covers \Soflomo\Purifier\PurifierViewHelper
 */
final class ModuleIntegrationTest extends TestCase
{
    private Application $application;

    protected function setUp(): void
    {
        $this->application = Application::init([
            'modules'                 => [
                'Laminas\Router',
                'Laminas\Filter',
                'Laminas\InputFilter',
                'Soflomo\Purifier',
            ],
            'module_listener_options' => [],
        ]);
    }

    public function testModuleIsLoaded(): void
    {
        $loadedModules = $this->application->getServiceManager()->get('ModuleManager')->getLoadedModules();

        self::assertArrayHasKey('Soflomo\Purifier', $loadedModules);
        self::assertInstanceOf(Module::class, $loadedModules['Soflomo\Purifier']);
    }

    public function testModuleConfigProvidesStandaloneDefaults(): void
    {
        $config = (new Module())->getConfig();

        self::assertFalse($config['soflomo_purifier']['standalone']);
        self::assertSame(
            'vendor/ezyang/htmlpurifier/library/HTMLPurifier.standalone.php',
            $config['soflomo_purifier']['standalone_path']
        );
    }

    public function testServicesAreRegistered(): void
    {
        $serviceManager = $this->application->getServiceManager();

        self::assertTrue($serviceManager->has(HTMLPurifier_Config::class));
        self::assertTrue($serviceManager->has(HTMLPurifier::class));
        self::assertInstanceOf(HTMLPurifier_Config::class, $serviceManager->get(HTMLPurifier_Config::class));
        self::assertInstanceOf(HTMLPurifier::class, $serviceManager->get(HTMLPurifier::class));
    }

    public function testFilterIsRegistered(): void
    {
        $filterManager = $this->application->getServiceManager()->get('FilterManager');

        self::assertTrue($filterManager->has(PurifierFilter::class));
        self::assertTrue($filterManager->has(PurifierFilter::ALIAS));

        $filter = $filterManager->get(PurifierFilter::class);
        self::assertInstanceOf(PurifierFilter::class, $filter);
        self::assertEquals($filter, $filterManager->get(PurifierFilter::ALIAS));
        self::assertSame('<p>ok</p>', $filter->filter('<p>ok<script>alert(1)</script></p>'));
    }

    public function testViewHelperIsRegistered(): void
    {
        $viewHelperManager = $this->application->getServiceManager()->get('ViewHelperManager');

        self::assertTrue($viewHelperManager->has(PurifierViewHelper::class));
        self::assertTrue($viewHelperManager->has(PurifierViewHelper::ALIAS));

        $helper = $viewHelperManager->get(PurifierViewHelper::class);
        self::assertInstanceOf(PurifierViewHelper::class, $helper);
        self::assertEquals($helper, $viewHelperManager->get(PurifierViewHelper::ALIAS));
        self::assertSame('<b>ok</b>', $helper('<b>ok</b><script>alert(1)</script>'));
    }

    public function testFilterOptionsArePassedThroughTheInputFilterFactory(): void
    {
        $inputFilter = new InputFilter();
        $this->application->getServiceManager()->get('InputFilterManager')->populateFactory($inputFilter);

        $config = ['HTML.AllowedElements' => 'a'];

        $inputFilter->add([
            'name'    => 'test',
            'filters' => [
                [
                    'name'    => PurifierFilter::ALIAS,
                    'options' => ['purifier_config' => $config],
                ],
            ],
        ]);

        $filter = $inputFilter->get('test')->getFilterChain()->getFilters()->top();

        self::assertInstanceOf(PurifierFilter::class, $filter);
        self::assertSame($config, $filter->getPurifierConfig());

        $inputFilter->setData(['test' => '<p><a>foo</a></p>']);
        self::assertTrue($inputFilter->isValid());
        self::assertSame('<a>foo</a>', $inputFilter->getValue('test'));
    }
}
