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
 * The amount a payment provider rule refers to: the base of the percentage fees (`additionPercent`,
 * `discountPercent`) and the amount compared by the `amount` condition. Which amount is the setting `base` of the
 * action/condition configuration:
 *
 * - `amount_to_pay` (default, also for configurations without the setting): what is paid through the payment
 *   provider, i.e. the total minus what other means of payment (credit vouchers) pay of it. An order paid completely
 *   by vouchers has a base of 0.
 * - `order_total`: the full total of the order, whatever pays it.
 *
 * Both never include the payment provider fee itself.
 */
interface PayableAmountResolverInterface
{
    public const string BASE_AMOUNT_TO_PAY = 'amount_to_pay';

    public const string BASE_ORDER_TOTAL = 'order_total';

    public const string CONFIGURATION_KEY = 'base';

    public const array BASES = [self::BASE_AMOUNT_TO_PAY, self::BASE_ORDER_TOTAL];

    /**
     * @param string $base one of the BASE_* constants; unknown values count as BASE_AMOUNT_TO_PAY
     */
    public function getAmount(PayableInterface $payable, string $base): int;

    /**
     * The base configured in an action/condition configuration (BASE_AMOUNT_TO_PAY when missing or unknown).
     */
    public function getBase(array $configuration): string;
}
