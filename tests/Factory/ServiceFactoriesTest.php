<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Test\Factory;

use HTMLPurifier;
use HTMLPurifier_Config;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;
use Soflomo\Purifier\Factory\HtmlPurifierFactory;
use Soflomo\Purifier\Factory\PurifierFilterFactory;
use Soflomo\Purifier\Factory\PurifierViewHelperFactory;
use Soflomo\Purifier\PurifierFilter;

/**
 * @uses \Soflomo\Purifier\PurifierFilter
 * @uses \Soflomo\Purifier\PurifierViewHelper
 * @uses \Soflomo\Purifier\Factory\HtmlPurifierConfigFactory
 *
 * @covers \Soflomo\Purifier\Factory\HtmlPurifierFactory
 * @covers \Soflomo\Purifier\Factory\PurifierFilterFactory
 * @covers \Soflomo\Purifier\Factory\PurifierViewHelperFactory
 */
final class ServiceFactoriesTest extends TestCase
{
    public function testHtmlPurifierFactoryUsesConfigService(): void
    {
        $config    = HTMLPurifier_Config::createDefault();
        $container = new ServiceManager(['services' => [HTMLPurifier_Config::class => $config]]);

        $purifier = (new HtmlPurifierFactory())($container);

        self::assertSame($config, $purifier->config);
    }

    public function testPurifierFilterFactoryPassesOptions(): void
    {
        $purifier  = new HTMLPurifier();
        $container = new ServiceManager(['services' => [HTMLPurifier::class => $purifier]]);
        $options   = ['purifier_config' => ['HTML.AllowedElements' => 'b']];

        $filter = (new PurifierFilterFactory())($container, PurifierFilter::class, $options);

        self::assertSame($options['purifier_config'], $filter->getPurifierConfig());
        self::assertSame('<b>x</b>', $filter->filter('<p><b>x</b></p>'));
    }

    public function testPurifierFilterFactoryWithoutOptions(): void
    {
        $container = new ServiceManager(['services' => [HTMLPurifier::class => new HTMLPurifier()]]);

        $filter = (new PurifierFilterFactory())($container);

        self::assertSame([], $filter->getPurifierConfig());
    }

    public function testPurifierViewHelperFactory(): void
    {
        $container = new ServiceManager(['services' => [HTMLPurifier::class => new HTMLPurifier()]]);

        $helper = (new PurifierViewHelperFactory())($container);

        self::assertSame('<i>x</i>', $helper->purify('<i>x</i><script></script>'));
    }
}
