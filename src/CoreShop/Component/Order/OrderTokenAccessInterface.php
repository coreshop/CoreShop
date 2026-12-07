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

namespace CoreShop\Component\Order;

use CoreShop\Component\Order\Model\OrderInterface;

/**
 * Tells how long the storefront pages of an order that need nothing but its token stay reachable: the thank-you
 * page, the revise page and the payment routes.
 */
interface OrderTokenAccessInterface
{
    /**
     * Whether the pages of the order that are opened with its token (thank-you, revise) are still served. An order
     * that is not accessible any more is answered like an order with an unknown token.
     */
    public function isAccessible(OrderInterface $order): bool;

    /**
     * Whether a payment of the order can be started through its payment routes: the order is still accessible and,
     * unless paying settled orders is allowed, something is left to pay (it is not paid, authorized, refunded or
     * cancelled).
     */
    public function isPayable(OrderInterface $order): bool;

    /**
     * The current visitor has just been identified as the customer of the order in another way than by its token
     * (the payment provider sent them back with the token of their payment): the pages of the order stay
     * reachable for this visitor for another lifetime, whatever the age of the order.
     */
    public function grant(OrderInterface $order): void;
}
