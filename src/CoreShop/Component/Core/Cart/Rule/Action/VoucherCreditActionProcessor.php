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

namespace CoreShop\Component\Core\Cart\Rule\Action;

use CoreShop\Component\Core\Cart\Rule\Applier\CartRuleApplierInterface;
use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Cart\Rule\Action\CartPriceRuleActionProcessorInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;

/**
 * A credit voucher is a means of payment (a multi-purpose voucher), not a price reduction: the action discounts
 * nothing, it only keeps the rule on the cart while the code has credit left. `CartVoucherCreditProcessor` lets the
 * credit pay the order (a neutral `voucher_credit` adjustment) and placing the order books it as a payment
 * (`VoucherCreditPaymentManagerInterface`).
 */
class VoucherCreditActionProcessor implements CartPriceRuleActionProcessorInterface
{
    /**
     * $moneyConverter and $cartRuleApplier are no longer used (the credit is no discount); kept for subclasses.
     */
    public function __construct(
        protected CurrencyConverterInterface $moneyConverter,
        protected CartRuleApplierInterface $cartRuleApplier,
        protected CartPriceRuleVoucherRepositoryInterface $voucherCodeRepository,
    ) {
    }

    public function applyRule(
        OrderInterface $cart,
        array $configuration,
        PriceRuleItemInterface $cartPriceRuleItem,
    ): bool {
        if (!$cartPriceRuleItem->getVoucherCode()) {
            return false;
        }

        $voucherCode = $this->voucherCodeRepository->findByCode($cartPriceRuleItem->getVoucherCode());

        if (!$voucherCode instanceof CartPriceRuleVoucherCodeInterface) {
            return false;
        }

        if (!$voucherCode->getCreditCurrency() || !$voucherCode->isCreditCode()) {
            return false;
        }

        // a code whose credit is spent does not apply
        return $voucherCode->getCreditAvailable() - $voucherCode->getCreditUsed() > 0;
    }

    public function unApplyRule(
        OrderInterface $cart,
        array $configuration,
        PriceRuleItemInterface $cartPriceRuleItem,
    ): bool {
        return true;
    }

    /**
     * Returns the discount in the base currency of the cart, the currency all non-converted values of the
     * cart are in. The remaining credit of the code is in its credit currency and is converted first.
     *
     * @deprecated since 2027.1: the credit is no discount any more, `CartVoucherCreditProcessor` computes what it pays
     */
    protected function getDiscount(OrderInterface $cart, CartPriceRuleVoucherCodeInterface $voucherCode): int
    {
        $creditRemaining = $voucherCode->getCreditAvailable() - $voucherCode->getCreditUsed();
        $baseCurrency = $cart->getBaseCurrency() ?? $cart->getStore()?->getCurrency();
        $creditCurrency = $voucherCode->getCreditCurrency();

        if ($baseCurrency instanceof CurrencyInterface && $creditCurrency instanceof CurrencyInterface) {
            $creditRemaining = $this->moneyConverter->convert(
                $creditRemaining,
                $creditCurrency->getIsoCode(),
                $baseCurrency->getIsoCode(),
            );
        }

        return min($cart->getTotal(), $creditRemaining);
    }
}
