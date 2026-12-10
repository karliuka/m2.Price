<?php
/**
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Faonni\Price\Test\Unit\Observer;

use Faonni\Price\Helper\Data as PriceHelper;
use Faonni\Price\Model\CalculatorInterface;
use Faonni\Price\Observer\ValidatorObserver;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\SalesRule\Model\Rule\Action\Discount\Data as DiscountData;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class ValidatorObserverTest extends TestCase
{
    /** @var PriceHelper&MockObject */
    private PriceHelper&MockObject $helper;

    /** @var CalculatorInterface&MockObject */
    private CalculatorInterface&MockObject $calculator;

    /** @var ValidatorObserver */
    private ValidatorObserver $observer;

    protected function setUp(): void
    {
        $this->helper = $this->createMock(PriceHelper::class);
        $this->calculator = $this->createMock(CalculatorInterface::class);
        $this->observer = new ValidatorObserver($this->calculator, $this->helper);
    }

    public function testExecuteRoundsAmountAndBaseAmountOnSameCurrencyQuote(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingDiscount')->willReturn(true);
        $this->calculator->expects($this->once())
            ->method('calculate')
            ->with(373.35)
            ->willReturn(374.0);

        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('quote_currency_code', 'ILS');
        $quote->setData('base_currency_code', 'ILS');

        $discountData = $this->getMockBuilder(DiscountData::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $discountData->setAmount(373.35);
        $discountData->setBaseAmount(373.35);

        $event = new Event(['quote' => $quote, 'result' => $discountData]);
        $observer = new Observer(['event' => $event]);

        $this->observer->execute($observer);

        $this->assertSame(374.0, $discountData->getAmount());
        $this->assertSame(374.0, $discountData->getBaseAmount());
    }

    public function testExecuteDoesNotOverwriteBaseAmountOnMultiCurrencyQuote(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingDiscount')->willReturn(true);
        $this->calculator->expects($this->once())
            ->method('calculate')
            ->with(99.5)
            ->willReturn(100.0);

        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $quote->setData('quote_currency_code', 'USD');
        $quote->setData('base_currency_code', 'ILS');

        $discountData = $this->getMockBuilder(DiscountData::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $discountData->setAmount(99.5);
        $discountData->setBaseAmount(350.25);

        $event = new Event(['quote' => $quote, 'result' => $discountData]);
        $observer = new Observer(['event' => $event]);

        $this->observer->execute($observer);

        $this->assertSame(100.0, $discountData->getAmount());
        $this->assertSame(350.25, $discountData->getBaseAmount());
    }

    public function testExecuteSkipsWhenDiscountRoundingDisabled(): void
    {
        $this->helper->method('isEnabled')->willReturn(true);
        $this->helper->method('isRoundingDiscount')->willReturn(false);
        $this->calculator->expects($this->never())->method('calculate');

        $discountData = $this->getMockBuilder(DiscountData::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $discountData->setAmount(373.35);
        $discountData->setBaseAmount(373.35);

        $event = new Event(['result' => $discountData]);
        $observer = new Observer(['event' => $event]);

        $this->observer->execute($observer);

        $this->assertSame(373.35, $discountData->getAmount());
        $this->assertSame(373.35, $discountData->getBaseAmount());
    }
}
