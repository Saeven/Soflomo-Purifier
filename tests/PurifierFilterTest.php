<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Test;

use ArrayIterator;
use HTMLPurifier;
use PHPUnit\Framework\TestCase;
use Soflomo\Purifier\PurifierFilter;
use stdClass;

/**
 * @covers \Soflomo\Purifier\PurifierFilter
 * @covers \Soflomo\Purifier\Factory\HtmlPurifierConfigFactory
 */
final class PurifierFilterTest extends TestCase
{
    private PurifierFilter $filter;

    protected function setUp(): void
    {
        $this->filter = new PurifierFilter(new HTMLPurifier());
    }

    public function testFilterWithDefaultConfig(): void
    {
        self::assertSame([], $this->filter->getPurifierConfig());
        self::assertSame(
            '<p><a>foobar</a></p>',
            $this->filter->filter('<p><a>fo<script>alert();</script>obar</a></p>')
        );
    }

    public function testFilterWithCustomConfig(): void
    {
        $this->filter->setPurifierConfig(['HTML.AllowedElements' => 'a']);

        self::assertSame(['HTML.AllowedElements' => 'a'], $this->filter->getPurifierConfig());
        self::assertSame('<a>foobar</a>', $this->filter->filter('<p><a>fo<script>alert();</script>obar</a></p>'));
    }

    public function testFilterWithCustomDefinitions(): void
    {
        $this->filter->setPurifierConfig([
            'HTML.DefinitionID'    => 'custom definitions',
            'Cache.DefinitionImpl' => null,
            'definitions'          => [
                'HTML' => [
                    'addAttribute' => [
                        ['span', 'foo', 'Text'],
                    ],
                ],
            ],
        ]);

        self::assertSame('<span foo="bar"></span>', $this->filter->filter('<span foo="bar"></span>'));
    }

    public function testOptionsCanBeInitializedWithConstructor(): void
    {
        $options = ['purifier_config' => ['HTML.AllowedElements' => 'a']];
        $filter  = new PurifierFilter(new HTMLPurifier(), $options);

        self::assertSame($options, $filter->getOptions());
        self::assertSame($options['purifier_config'], $filter->getPurifierConfig());
    }

    public function testOptionsCanBeInitializedWithTraversable(): void
    {
        $options = ['purifier_config' => ['HTML.AllowedElements' => 'a']];
        $filter  = new PurifierFilter(new HTMLPurifier(), new ArrayIterator($options));

        self::assertSame($options['purifier_config'], $filter->getPurifierConfig());
    }

    public function testEmptyOptionsKeepDefaults(): void
    {
        $filter = new PurifierFilter(new HTMLPurifier(), []);

        self::assertSame(['purifier_config' => []], $filter->getOptions());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function nonScalarValues(): iterable
    {
        yield 'null' => [null];
        yield 'array' => [['<script>x</script>']];
        yield 'object' => [new stdClass()];
    }

    /**
     * @dataProvider nonScalarValues
     * @param mixed $value
     */
    public function testNonScalarValuesAreReturnedUntouched($value): void
    {
        self::assertSame($value, $this->filter->filter($value));
    }

    public function testScalarValuesAreCastToString(): void
    {
        self::assertSame('42', $this->filter->filter(42));
        self::assertSame('1.5', $this->filter->filter(1.5));
    }
}
