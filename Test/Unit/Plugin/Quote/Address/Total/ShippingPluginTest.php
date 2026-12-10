<?php
/**
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Faonni\Price\Test\Unit\Plugin\Quote\Address\Total;

use Faonni\Price\Helper\Data as PriceHelper;
use Faonni\Price\Plugin\Quote\Address\Total\ShippingPlugin;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\Shipping;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class ShippingPluginTest extends TestCase
{
    /** @var PriceHelper&MockObject */
    private PriceHelper&MockObject $helper;

    /** @var Shipping&MockObject */
    private Shipping&MockObject $subject;

    /** @var ShippingAssignmentInterface&MockObject */
    private ShippingAssignmentInterface&MockObject $shippingAssignment;

    /** @var ShippingPlugin */
    private ShippingPlugin $plugin;

    protected function setUp(): void
    {
        $this->helper = $this->createMock(PriceHelper::class);
        $this->subject = $this->createMock(Shipping::class);
        $this->subject->method('getCode')->willReturn('shipping');
        $this->shippingAssignment = $this->createMock(ShippingAssignmentInterface::class);
        $this->plugin = new ShippingPlugin($this->helper);
    }

    public function testAfterCollectAlignsBaseShippingForSameCurrency(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingBasePrice')->willReturn(true);

        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('quote_currency_code', 'ILS');
        $quote->setData('base_currency_code', 'ILS');

        $total = $this->getMockBuilder(Total::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setBaseTotalAmount'])
            ->getMock();
        $total->setData('shipping_amount', 30.0);
        $total->setData('base_shipping_amount', 29.90);
        $total->expects($this->once())
            ->method('setBaseTotalAmount')
            ->with('shipping', 30.0);

        $this->plugin->afterCollect($this->subject, $this->subject, $quote, $this->shippingAssignment, $total);

        $this->assertSame(30.0, $total->getData('base_shipping_amount'));
    }

    public function testAfterCollectSkipsForMultiCurrency(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingBasePrice')->willReturn(true);

        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('quote_currency_code', 'USD');
        $quote->setData('base_currency_code', 'ILS');

        $total = $this->getMockBuilder(Total::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setBaseTotalAmount'])
            ->getMock();
        $total->setData('shipping_amount', 10.0);
        $total->setData('base_shipping_amount', 35.50);
        $total->expects($this->never())->method('setBaseTotalAmount');

        $this->plugin->afterCollect($this->subject, $this->subject, $quote, $this->shippingAssignment, $total);

        $this->assertSame(35.50, $total->getData('base_shipping_amount'));
    }

    public function testAfterCollectSkipsWhenDisabled(): void
    {
        $this->helper->method('isEnabled')->willReturn(false);

        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('quote_currency_code', 'ILS');
        $quote->setData('base_currency_code', 'ILS');

        $total = $this->getMockBuilder(Total::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['setBaseTotalAmount'])
            ->getMock();
        $total->setData('shipping_amount', 30.0);
        $total->setData('base_shipping_amount', 29.90);
        $total->expects($this->never())->method('setBaseTotalAmount');

        $this->plugin->afterCollect($this->subject, $this->subject, $quote, $this->shippingAssignment, $total);

        $this->assertSame(29.90, $total->getData('base_shipping_amount'));
    }
}
