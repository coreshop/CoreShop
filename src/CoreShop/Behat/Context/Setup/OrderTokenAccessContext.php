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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Carbon\Carbon;
use CoreShop\Behat\Service\Order\OrderTokenAccessSwitch;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\OrderSaleStates;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use Pimcore\Cache\RuntimeCache;
use Pimcore\Model\Tool\SettingsStore;
use Webmozart\Assert\Assert;

/**
 * Sets `core_shop_order.order_token_lifetime` and `core_shop_order.allow_payment_of_settled_orders` for the scenario,
 * in the web server and in the Behat process ({@see OrderTokenAccessSwitch}), and makes an order the storefront
 * placed older. Every scenario starts with the configured values, and the switches are removed after it (the next
 * scenario on the same database may belong to a suite without this context).
 */
final class OrderTokenAccessContext implements Context
{
    public function __construct(
        private RepositoryInterface $orderRepository,
    ) {
    }

    #[BeforeScenario]
    #[AfterScenario]
    public function resetTheSwitches(): void
    {
        SettingsStore::delete(OrderTokenAccessSwitch::SETTING_LIFETIME, OrderTokenAccessSwitch::SCOPE);
        SettingsStore::delete(OrderTokenAccessSwitch::SETTING_SETTLED_ORDERS, OrderTokenAccessSwitch::SCOPE);
    }

    #[Given('/^the order token lifetime is (\d+) seconds$/')]
    public function theOrderTokenLifetimeIs(int $seconds): void
    {
        SettingsStore::set(OrderTokenAccessSwitch::SETTING_LIFETIME, $seconds, SettingsStore::TYPE_INTEGER, OrderTokenAccessSwitch::SCOPE);
    }

    #[Given('/^paying settled orders again is (allowed|not allowed)$/')]
    public function payingSettledOrdersAgainIs(string $allowed): void
    {
        SettingsStore::set(OrderTokenAccessSwitch::SETTING_SETTLED_ORDERS, 'allowed' === $allowed, SettingsStore::TYPE_BOOLEAN, OrderTokenAccessSwitch::SCOPE);
    }

    /**
     * Moves the latest order of the customer into the past: its order date and the creation date of its object.
     */
    #[Given('/^the stored order of "([^"]+)" was placed (\d+) (second|minute|hour|day)s? ago$/')]
    public function theStoredOrderWasPlacedAgo(string $email, int $amount, string $unit): void
    {
        RuntimeCache::clear();

        $orders = array_values(array_filter(
            $this->orderRepository->findAll(),
            static fn (mixed $order): bool => $order instanceof OrderInterface &&
                OrderSaleStates::STATE_ORDER === $order->getSaleState() &&
                $order->getCustomer()?->getEmail() === $email,
        ));

        Assert::notEmpty($orders, sprintf('There is no order of "%s".', $email));

        usort($orders, static fn (OrderInterface $a, OrderInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

        $order = $orders[0];
        $orderDate = Carbon::now()->sub($unit, $amount);

        $order->setOrderDate($orderDate);
        $order->setCreationDate($orderDate->getTimestamp());
        $order->save();
    }
}
