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
use CoreShop\Component\Payment\Model\PayableInterface;
use CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface;

/**
 * The base amounts of payment provider rules for carts and orders, in the money of the store (like the amounts of the
 * rules and the fee adjustment):
 *
 * - `order_total`: the gross total without the payment provider fee;
 * - `amount_to_pay`: that total minus what credit vouchers pay of it (a cart: the remaining credit of its credit
 *   voucher codes; a placed order: its `voucher_credit` adjustments), never below 0.
 *
 * The fee itself is never part of the base, so the same rule gives the same result while the fee is calculated
 * (`CartPaymentProcessor`) and when the payment step checks which providers the cart may use.
 */
final class OrderPayableAmountResolver implements PayableAmountResolverInterface
{
    public function __construct(
        private PayableAmountResolverInterface $inner,
        private VoucherCreditPaymentManagerInterface $voucherCreditPaymentManager,
    ) {
    }

    public function getAmount(PayableInterface $payable, string $base): int
    {
        if (!$payable instanceof OrderInterface) {
            return $this->inner->getAmount($payable, $base);
        }

        $total = max(0, $payable->getTotal(true) - $payable->getAdjustmentsTotal(AdjustmentInterface::PAYMENT, true));

        if (self::BASE_ORDER_TOTAL === $base) {
            return $total;
        }

        return max(0, $total - $this->voucherCreditPaymentManager->getVoucherCredit($payable));
    }

    public function getBase(array $configuration): string
    {
        return $this->inner->getBase($configuration);
    }
}
