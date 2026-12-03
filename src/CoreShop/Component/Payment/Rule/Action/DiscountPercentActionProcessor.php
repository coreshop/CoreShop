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

namespace CoreShop\Component\Payment\Rule\Action;

use CoreShop\Component\Payment\Model\PayableInterface;
use CoreShop\Component\Payment\Model\PaymentProviderInterface;
use CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface;

/**
 * The fee is a percentage of the amount configured by `base` (see `PayableAmountResolverInterface`): by default what
 * is paid through the payment provider (after credit vouchers), or the full order total.
 */
class DiscountPercentActionProcessor implements ProviderPriceModificationActionProcessorInterface
{
    public function __construct(
        protected ?PayableAmountResolverInterface $amountResolver = null,
    ) {
    }

    public function getModification(PaymentProviderInterface $paymentProvider, PayableInterface $payable, int $price, array $configuration, array $context): int
    {
        if (null !== $this->amountResolver) {
            $price = $this->amountResolver->getAmount($payable, $this->amountResolver->getBase($configuration));
        }

        return (int) round(-1 * ($price * ($configuration['percent'] / 100)));
    }
}
