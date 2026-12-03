<?php

declare(strict_types=1);

namespace Soflomo\Purifier\Test;

use HTMLPurifier;
use PHPUnit\Framework\TestCase;
use Soflomo\Purifier\PurifierViewHelper;

/**
 * @covers \Soflomo\Purifier\PurifierViewHelper
 */
final class PurifierViewHelperTest extends TestCase
{
    private PurifierViewHelper $helper;

    protected function setUp(): void
    {
        $this->helper = new PurifierViewHelper(new HTMLPurifier());
    }

    public function testInvokeWithoutArgumentReturnsHelper(): void
    {
        self::assertSame($this->helper, ($this->helper)());
    }

    public function testInvokeWithHtmlPurifiesIt(): void
    {
        self::assertSame('<p>foo</p>', ($this->helper)('<p>foo<script>alert(1)</script></p>'));
    }

    public function testPurify(): void
    {
        self::assertSame('<a href="#">x</a>', $this->helper->purify('<a href="#" onclick="evil()">x</a>'));
    }
}
