<?php
/**
 * Copyright © 2026 Studio Raz. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Faonni\Price\Plugin\Quote\Address\Total;

use Faonni\Price\Helper\Data as PriceHelper;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\Shipping;

/**
 * Aligns base_shipping_amount with rounded shipping_amount on same-currency quotes
 * when base-price rounding is enabled.
 */
class ShippingPlugin
{
    /**
     * @param PriceHelper $helper
     */
    public function __construct(
        private readonly PriceHelper $helper
    ) {
    }

    /**
     * Sync base shipping total with converted shipping total when currencies match.
     *
     * @param Shipping $subject
     * @param Shipping $result
     * @param Quote $quote
     * @param ShippingAssignmentInterface $shippingAssignment
     * @param Total $total
     * @return Shipping
     */
    public function afterCollect(
        Shipping $subject,
        Shipping $result,
        Quote $quote,
        ShippingAssignmentInterface $shippingAssignment,
        Total $total
    ): Shipping {
        if (!$this->helper->isEnabled() || !$this->helper->isRoundingBasePrice()) {
            return $result;
        }

        if ((string)$quote->getQuoteCurrencyCode() !== (string)$quote->getBaseCurrencyCode()) {
            return $result;
        }

        $shippingAmount = $total->getShippingAmount();
        $baseShippingAmount = $total->getBaseShippingAmount();

        if ($shippingAmount !== null
            && $baseShippingAmount !== null
            && abs((float)$shippingAmount - (float)$baseShippingAmount) > 0.00001
        ) {
            $total->setBaseShippingAmount($shippingAmount);
            $total->setBaseTotalAmount($subject->getCode(), $shippingAmount);
        }

        return $result;
    }
}
