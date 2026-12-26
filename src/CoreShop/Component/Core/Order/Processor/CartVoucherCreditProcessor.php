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

namespace CoreShop\Component\Core\Order\Processor;

use CoreShop\Component\Core\Payment\VoucherCreditPaymentManagerInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Factory\AdjustmentFactoryInterface;
use CoreShop\Component\Order\Model\AdjustmentInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Processor\CartProcessorInterface;

/**
 * A credit voucher (`voucherCredit` action) pays the order up to its remaining credit: the whole gross total (items,
 * shipping, payment fee), which this processor finds complete after `CartPaymentProcessor` (priority 300). What it
 * pays is a neutral `voucher_credit` adjustment labelled with the code (negative amount): totals and taxes stay as
 * they are, the amount to pay with the payment provider is the total plus these adjustments. Placing the order books
 * them as payments (`VoucherCreditPaymentManagerInterface::bookPayments()`).
 */
final class CartVoucherCreditProcessor implements CartProcessorInterface
{
    public function __construct(
        private VoucherCreditPaymentManagerInterface $voucherCreditPaymentManager,
        private AdjustmentFactoryInterface $adjustmentFactory,
    ) {
    }

    public function process(OrderInterface $cart): void
    {
        if ($cart->isImmutable()) {
            return;
        }

        $cart->removeAdjustments(AdjustmentInterface::VOUCHER_CREDIT);

        $currency = $cart->getStore()?->getCurrency();

        if (!$currency instanceof CurrencyInterface) {
            return;
        }

        $open = $cart->getTotal(true);

        foreach ($this->voucherCreditPaymentManager->getCreditVoucherCodes($cart) as $voucherCode) {
            if ($open <= 0) {
                break;
            }

            $paid = min($open, $this->voucherCreditPaymentManager->getRemainingCredit($voucherCode, $currency->getIsoCode()));

            if ($paid <= 0) {
                continue;
            }

            $open -= $paid;

            $cart->addAdjustment($this->adjustmentFactory->createWithData(
                AdjustmentInterface::VOUCHER_CREDIT,
                $voucherCode->getCode(),
                -1 * $paid,
                -1 * $paid,
                true,
            ));
        }
    }
}
