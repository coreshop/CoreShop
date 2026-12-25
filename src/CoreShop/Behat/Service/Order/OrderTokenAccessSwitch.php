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

namespace CoreShop\Behat\Service\Order;

use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\OrderTokenAccess;
use CoreShop\Component\Order\OrderTokenAccessGrantStorageInterface;
use CoreShop\Component\Order\OrderTokenAccessInterface;
use Pimcore\Model\Tool\SettingsStore;

/**
 * Lets a scenario set `core_shop_order.order_token_lifetime` and `core_shop_order.allow_payment_of_settled_orders`
 * for the web server and the Behat process at once (Setup\OrderTokenAccessContext): the values are kept in
 * Pimcore's settings store, which both share through the database. A value that is not set is the configured one.
 */
final class OrderTokenAccessSwitch implements OrderTokenAccessInterface
{
    public const SETTING_LIFETIME = 'order_token_lifetime';

    public const SETTING_SETTLED_ORDERS = 'allow_payment_of_settled_orders';

    public const SCOPE = 'coreshop_behat';

    public function __construct(
        private OrderTokenAccessInterface $inner,
        private int $lifetime,
        private bool $allowPaymentOfSettledOrders,
        private OrderTokenAccessGrantStorageInterface $grantStorage,
    ) {
    }

    public function isAccessible(OrderInterface $order): bool
    {
        return $this->resolve()->isAccessible($order);
    }

    public function isPayable(OrderInterface $order): bool
    {
        return $this->resolve()->isPayable($order);
    }

    public function grant(OrderInterface $order): void
    {
        $this->resolve()->grant($order);
    }

    private function resolve(): OrderTokenAccessInterface
    {
        $lifetime = SettingsStore::get(self::SETTING_LIFETIME, self::SCOPE);
        $paidOrders = SettingsStore::get(self::SETTING_SETTLED_ORDERS, self::SCOPE);

        if (null === $lifetime && null === $paidOrders) {
            return $this->inner;
        }

        return new OrderTokenAccess(
            null === $lifetime ? $this->lifetime : (int) $lifetime->getData(),
            null === $paidOrders ? $this->allowPaymentOfSettledOrders : (bool) $paidOrders->getData(),
            $this->grantStorage,
        );
    }
}
