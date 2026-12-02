<?php

declare(strict_types=1);

/*
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 *
 */

namespace CoreShop\Component\Core\Payment;

use CoreShop\Component\Order\Model\AdjustmentInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Payment\Model\PayableInterface;
use CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface;
use CoreShop\Component\Rule\Model\ActionInterface;
use Pimcore\Model\DataObject\Fieldcollection;

/**
 * The base amounts of payment provider rules for carts and orders, in the money of the store (like the amounts of the
 * rules and the fee adjustment):
 *
 * - `amount_to_pay`: the gross total without the payment provider fee. A credit voucher (cart price rule action
 *   `voucherCredit`) is a discount on the cart, so this total is what is left after the vouchers.
 * - `order_total`: that total plus what credit vouchers took off (the full order total without the fee).
 *
 * The fee itself is never part of the base, so the same rule gives the same result while the fee is calculated
 * (`CartPaymentProcessor`) and when the payment step checks which providers the cart may use.
 */
final class OrderPayableAmountResolver implements PayableAmountResolverInterface
{
    public function __construct(
        private PayableAmountResolverInterface $inner,
    ) {
    }

    public function getAmount(PayableInterface $payable, string $base): int
    {
        if (!$payable instanceof OrderInterface) {
            return $this->inner->getAmount($payable, $base);
        }

        $total = max(0, $payable->getTotal(true) - $payable->getAdjustmentsTotal(AdjustmentInterface::PAYMENT, true));

        if (self::BASE_ORDER_TOTAL !== $base) {
            return $total;
        }

        return $total + $this->getVoucherCreditDiscount($payable);
    }

    public function getBase(array $configuration): string
    {
        return $this->inner->getBase($configuration);
    }

    /**
     * What the credit vouchers of the order took off its total (positive).
     */
    private function getVoucherCreditDiscount(OrderInterface $order): int
    {
        $priceRuleItems = $order->getPriceRuleItems();

        if (!$priceRuleItems instanceof Fieldcollection) {
            return 0;
        }

        $discount = 0;

        foreach ($priceRuleItems->getItems() as $item) {
            if ($item instanceof PriceRuleItemInterface && $this->isCreditRule($item)) {
                $discount += -1 * $item->getDiscount(true);
            }
        }

        return max(0, $discount);
    }

    private function isCreditRule(PriceRuleItemInterface $item): bool
    {
        if (!$item->getVoucherCode()) {
            return false;
        }

        foreach ($item->getCartPriceRule()?->getActions() ?? [] as $action) {
            if ($action instanceof ActionInterface && 'voucherCredit' === $action->getType()) {
                return true;
            }
        }

        return false;
    }
}
