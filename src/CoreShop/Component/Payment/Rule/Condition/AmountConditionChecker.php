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

namespace CoreShop\Component\Payment\Rule\Condition;

use CoreShop\Component\Payment\Model\PayableInterface;
use CoreShop\Component\Payment\Model\PaymentProviderInterface;
use CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface;

/**
 * Compares the amount configured by `base` (see `PayableAmountResolverInterface`) with the minimum and maximum: by
 * default what is paid through the payment provider (after credit vouchers), or the full order total.
 */
class AmountConditionChecker extends AbstractConditionChecker
{
    public function __construct(
        protected ?PayableAmountResolverInterface $amountResolver = null,
    ) {
    }

    public function isPaymentProviderRuleValid(PaymentProviderInterface $paymentProvider, PayableInterface $payable, array $configuration): bool
    {
        $minAmount = $configuration['minAmount'];
        $maxAmount = $configuration['maxAmount'];

        $totalAmount = null !== $this->amountResolver
            ? $this->amountResolver->getAmount($payable, $this->amountResolver->getBase($configuration))
            : (int) $payable->getPaymentTotal();

        if ($totalAmount < 0) {
            $totalAmount = 0;
        }

        if ($minAmount > 0) {
            if ($totalAmount < $minAmount) {
                return false;
            }
        }

        if ($maxAmount > 0) {
            if ($totalAmount > $maxAmount) {
                return false;
            }
        }

        return true;
    }
}
