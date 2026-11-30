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

namespace CoreShop\Component\Payment\Resolver;

use CoreShop\Component\Payment\Model\PayableInterface;

/**
 * Without knowledge of other means of payment both bases are the payment total of the payable. CoreShop's orders and
 * carts are resolved by `CoreShop\Component\Core\Payment\OrderPayableAmountResolver` (credit vouchers).
 */
class PayableAmountResolver implements PayableAmountResolverInterface
{
    public function getAmount(PayableInterface $payable, string $base): int
    {
        return max(0, (int) $payable->getPaymentTotal());
    }

    public function getBase(array $configuration): string
    {
        $base = $configuration[self::CONFIGURATION_KEY] ?? null;

        return self::BASE_ORDER_TOTAL === $base ? self::BASE_ORDER_TOTAL : self::BASE_AMOUNT_TO_PAY;
    }
}
