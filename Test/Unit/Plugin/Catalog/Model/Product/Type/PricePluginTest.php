<?php
/**
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Faonni\Price\Test\Unit\Plugin\Catalog\Model\Product\Type;

use Faonni\Price\Helper\Data as PriceHelper;
use Faonni\Price\Model\CalculatorInterface;
use Faonni\Price\Plugin\Catalog\Model\Product\Type\PricePlugin;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\Price;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class PricePluginTest extends TestCase
{
    /** @var PriceHelper&MockObject */
    private PriceHelper&MockObject $helper;

    /** @var CalculatorInterface&MockObject */
    private CalculatorInterface&MockObject $calculator;

    /** @var Price&MockObject */
    private Price&MockObject $subject;

    /** @var PricePlugin */
    private PricePlugin $plugin;

    protected function setUp(): void
    {
        $this->helper = $this->createMock(PriceHelper::class);
        $this->calculator = $this->createMock(CalculatorInterface::class);
        $this->subject = $this->createMock(Price::class);
        $this->plugin = new PricePlugin($this->calculator, $this->helper);
    }

    public function testAfterGetFinalPriceRoundsAndUpdatesProductWhenEnabled(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingBasePrice')->willReturn(true);
        $this->calculator->expects($this->once())
            ->method('calculate')
            ->with(2195.98)
            ->willReturn(2196.0);

        $product = $this->createMock(Product::class);
        $product->expects($this->once())->method('setFinalPrice')->with(2196.0);

        $result = $this->plugin->afterGetFinalPrice($this->subject, 2195.98, 1, $product);

        $this->assertSame(2196.0, $result);
    }

    public function testAfterGetFinalPriceSkipsWhenBasePriceRoundingDisabled(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingBasePrice')->willReturn(false);
        $this->calculator->expects($this->never())->method('calculate');

        $product = $this->createMock(Product::class);
        $product->expects($this->never())->method('setFinalPrice');

        $result = $this->plugin->afterGetFinalPrice($this->subject, 2195.98, 1, $product);

        $this->assertSame(2195.98, $result);
    }

    public function testAfterGetFinalPricePassesThroughNullAndFalse(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingBasePrice')->willReturn(true);
        $this->calculator->expects($this->never())->method('calculate');

        $product = $this->createMock(Product::class);

        $this->assertNull($this->plugin->afterGetFinalPrice($this->subject, null, 1, $product));
        $this->assertFalse($this->plugin->afterGetFinalPrice($this->subject, false, 1, $product));
    }
}
