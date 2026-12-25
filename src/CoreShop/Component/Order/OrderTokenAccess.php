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

use Carbon\Carbon;
use CoreShop\Component\Order\Model\OrderInterface;

class OrderTokenAccess implements OrderTokenAccessInterface
{
    /**
     * Payment states of an order nothing is left to pay for.
     */
    private const array SETTLED_PAYMENT_STATES = [
        OrderPaymentStates::STATE_PAID,
        OrderPaymentStates::STATE_AUTHORIZED,
        OrderPaymentStates::STATE_PARTIALLY_REFUNDED,
        OrderPaymentStates::STATE_REFUNDED,
        OrderPaymentStates::STATE_CANCELLED,
    ];

    /**
     * @param int  $lifetime                    seconds after the order date the token pages stay reachable, 0: no
     *                                          limit
     * @param bool $allowPaymentOfSettledOrders whether the payment routes start a payment for an order that is
     *                                          paid, authorized, refunded or cancelled
     */
    public function __construct(
        private int $lifetime = 0,
        private bool $allowPaymentOfSettledOrders = false,
        private ?OrderTokenAccessGrantStorageInterface $grantStorage = null,
    ) {
    }

    public function isAccessible(OrderInterface $order): bool
    {
        if ($this->lifetime <= 0) {
            return true;
        }

        $placedAt = $this->getPlacedAt($order);

        if (null === $placedAt || $this->isWithinLifetime($placedAt)) {
            return true;
        }

        $grantedAt = $this->grantStorage?->getGrantedAt($order);

        return null !== $grantedAt && $this->isWithinLifetime($grantedAt);
    }

    public function isPayable(OrderInterface $order): bool
    {
        if (!$this->isAccessible($order)) {
            return false;
        }

        if ($this->allowPaymentOfSettledOrders) {
            return true;
        }

        return !$this->isSettled($order);
    }

    public function grant(OrderInterface $order): void
    {
        // without a lifetime there is nothing to extend (and no reason to start a session)
        if ($this->lifetime <= 0) {
            return;
        }

        $this->grantStorage?->store($order, Carbon::now()->getTimestamp());
    }

    /**
     * Nothing is left to pay: the order is paid, authorized or refunded, or it has been cancelled.
     */
    private function isSettled(OrderInterface $order): bool
    {
        if (OrderStates::STATE_CANCELLED === $order->getOrderState()) {
            return true;
        }

        return in_array($order->getPaymentState(), self::SETTLED_PAYMENT_STATES, true);
    }

    private function isWithinLifetime(int $since): bool
    {
        return $since + $this->lifetime >= Carbon::now()->getTimestamp();
    }

    /**
     * The order date; a sale without one (a cart) is as old as its object.
     */
    private function getPlacedAt(OrderInterface $order): ?int
    {
        $orderDate = $order->getOrderDate();

        if (null !== $orderDate) {
            return $orderDate->getTimestamp();
        }

        $creationDate = $order->getCreationDate();

        return is_int($creationDate) ? $creationDate : null;
    }
}
