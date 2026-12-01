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
use Behat\Step\Given;
use Carbon\Carbon;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Bundle\WorkflowBundle\Applier\StateMachineApplierInterface;
use CoreShop\Component\Core\Model\CarrierInterface;
use CoreShop\Component\Core\Model\CustomerInterface;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Core\Model\PaymentProviderInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Order\Factory\OrderItemFactoryInterface;
use CoreShop\Component\Order\Manager\CartManagerInterface;
use CoreShop\Component\Order\OrderSaleTransitions;
use CoreShop\Component\Order\OrderStates;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\StorageList\StorageListItemQuantityModifierInterface;
use CoreShop\Component\StorageList\StorageListModifierInterface;
use CoreShop\Component\Store\Context\StoreContextInterface;

/**
 * Sales of a customer, each one from a cart of its own. "my cart" of {@see CartContext} is one
 * cart per scenario; these steps create as many orders, quotes and carts as a scenario needs.
 * The sale is stored as "order" ("quote", "cart") in the shared storage.
 */
final class SaleContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private StoreContextInterface $storeContext,
        private FactoryInterface $orderFactory,
        private OrderItemFactoryInterface $orderItemFactory,
        private StorageListModifierInterface $cartModifier,
        private StorageListItemQuantityModifierInterface $cartQuantityModifier,
        private CartManagerInterface $cartManager,
        private StateMachineApplierInterface $stateMachineApplier,
    ) {
    }

    #[Given('/^there is an order of (customer "[^"]+") with (?:the )?(product "[^"]+")(?: x (\d+))?$/')]
    public function thereIsAnOrder(CustomerInterface $customer, ProductInterface $product, int $quantity = 1): void
    {
        $sale = $this->createCart($customer, $product, $quantity);

        $this->stateMachineApplier->apply($sale, OrderSaleTransitions::IDENTIFIER, OrderSaleTransitions::TRANSITION_ORDER);

        $this->sharedStorage->set('order', $sale);
    }

    #[Given('/^there is a quote of (customer "[^"]+") with (?:the )?(product "[^"]+")(?: x (\d+))?$/')]
    public function thereIsAQuote(CustomerInterface $customer, ProductInterface $product, int $quantity = 1): void
    {
        $sale = $this->createCart($customer, $product, $quantity);

        $this->stateMachineApplier->apply($sale, OrderSaleTransitions::IDENTIFIER, OrderSaleTransitions::TRANSITION_QUOTE);

        $this->sharedStorage->set('quote', $sale);
    }

    #[Given('/^there is a cart of (customer "[^"]+") with (?:the )?(product "[^"]+")(?: x (\d+))?$/')]
    public function thereIsACart(CustomerInterface $customer, ProductInterface $product, int $quantity = 1): void
    {
        $this->sharedStorage->set('cart', $this->createCart($customer, $product, $quantity));
    }

    /**
     * Moves the order of the scenario (the last one created) to another date: its order date and
     * the creation date of its object, the reports use both.
     */
    #[Given('/^the order was placed on "([^"]+)"$/')]
    public function theOrderWasPlacedOn(string $date): void
    {
        $order = $this->getSale('order');
        $orderDate = new Carbon($date);

        $order->setOrderDate($orderDate);
        $order->setCreationDate($orderDate->getTimestamp());
        $order->save();
    }

    #[Given('/^the cart was created on "([^"]+)"$/')]
    public function theCartWasCreatedOn(string $date): void
    {
        $cart = $this->getSale('cart');

        $cart->setCreationDate((new Carbon($date))->getTimestamp());
        $cart->save();
    }

    /**
     * Sets the order state without the workflow (which needs payments, shipments and invoices).
     */
    #[Given('/^the order is complete$/')]
    public function theOrderIsComplete(): void
    {
        $order = $this->getSale('order');

        $order->setOrderState(OrderStates::STATE_COMPLETE);
        $order->save();
    }

    #[Given('/^the order was shipped with the (carrier "[^"]+")$/')]
    public function theOrderWasShippedWith(CarrierInterface $carrier): void
    {
        $order = $this->getSale('order');

        $order->setCarrier($carrier);
        $order->save();
    }

    #[Given('/^the order was paid with the (payment provider "[^"]+")$/')]
    public function theOrderWasPaidWith(PaymentProviderInterface $paymentProvider): void
    {
        $order = $this->getSale('order');

        $order->setPaymentProvider($paymentProvider);
        $order->save();
    }

    private function getSale(string $type): OrderInterface
    {
        $sale = $this->sharedStorage->get($type);

        if (!$sale instanceof OrderInterface) {
            throw new \RuntimeException(sprintf('There is no %s in this scenario.', $type));
        }

        return $sale;
    }

    private function createCart(CustomerInterface $customer, ProductInterface $product, int $quantity): OrderInterface
    {
        $store = $this->storeContext->getStore();

        /** @var OrderInterface $cart */
        $cart = $this->orderFactory->createNew();
        $cart->setStore($store);
        $cart->setCurrency($store->getCurrency());
        $cart->setLocaleCode('en');
        $cart->setCustomer($customer);

        $address = $customer->getDefaultAddress() ?? (array_values($customer->getAddresses() ?? [])[0] ?? null);

        if (null !== $address) {
            $cart->setShippingAddress($address);
            $cart->setInvoiceAddress($address);
        }

        $item = $this->orderItemFactory->createWithPurchasable($product);
        $this->cartQuantityModifier->modify($item, $quantity);
        $this->cartModifier->addToList($cart, $item);
        $this->cartManager->persistCart($cart);

        return $cart;
    }
}
