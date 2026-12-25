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
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Bundle\WorkflowBundle\Applier\StateMachineApplier;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Core\Payment\VoucherCreditPaymentManagerInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\OrderInvoiceTransitions;
use CoreShop\Component\Order\OrderSaleTransitions;
use CoreShop\Component\Order\OrderShipmentTransitions;
use CoreShop\Component\Order\OrderTransitions;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\PaymentTransitions;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use CoreShop\Component\Store\Context\StoreContextInterface;
use Webmozart\Assert\Assert;

final class OrderContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private StoreContextInterface $storeContext,
        private StateMachineApplier $stateMachineApplier,
        private ?PaymentRepositoryInterface $paymentRepository = null,
    ) {
    }

    /**
     * The payment a credit voucher booked when the order was created (a refund gives the credit back).
     */
    #[Given('/^I apply payment transition "([^"]+)" to the voucher payment "([^"]+)" of (my order)$/')]
    public function iApplyPaymentTransitionToTheVoucherPayment(string $transition, string $code, OrderInterface $order): void
    {
        Assert::notNull($this->paymentRepository);

        foreach ($this->paymentRepository->findForPayable($order) as $payment) {
            if (($payment->getDetails()[VoucherCreditPaymentManagerInterface::DETAIL_VOUCHER_CODE] ?? null) === $code) {
                $this->stateMachineApplier->apply($payment, PaymentTransitions::IDENTIFIER, $transition, false);

                return;
            }
        }

        throw new \RuntimeException(sprintf('The order has no payment of the voucher "%s".', $code));
    }

    #[Given('/^I create an order from (my cart)$/')]
    public function transformCartToOrder(OrderInterface $cart): void
    {
        $cart->setStore($this->storeContext->getStore());

        $this->stateMachineApplier->apply($cart, OrderSaleTransitions::IDENTIFIER, OrderSaleTransitions::TRANSITION_ORDER);

        $this->sharedStorage->set('order', $cart);
    }

    /**
     * Makes the order look like one placed before the converted discount was stored on its price rule items: the
     * migration adding the fields leaves 0 there.
     */
    #[Given('/^the price rule items of (my order) have no converted discount$/')]
    public function thePriceRuleItemsOfMyOrderHaveNoConvertedDiscount(OrderInterface $order): void
    {
        foreach ($order->getPriceRuleItems()?->getItems() ?? [] as $item) {
            if ($item instanceof PriceRuleItemInterface) {
                $item->setConvertedDiscount(0, true);
                $item->setConvertedDiscount(0, false);
            }
        }

        $order->save();
    }

    #[Given('/^I create a quote from (my cart)$/')]
    public function transformCartToQuote(OrderInterface $cart): void
    {
        $cart->setStore($this->storeContext->getStore());

        $this->stateMachineApplier->apply($cart, OrderSaleTransitions::IDENTIFIER, OrderSaleTransitions::TRANSITION_QUOTE);

        $this->sharedStorage->set('quote', $cart);
    }

    #[Given('/^I apply payment transition "([^"]+)" to (latest order payment)$/')]
    public function iApplyPaymentStateToLatestOrderPayment($paymentTransition, PaymentInterface $payment): void
    {
        $this->stateMachineApplier->apply($payment, PaymentTransitions::IDENTIFIER, $paymentTransition);
    }

    #[Given('/^I apply transition "([^"]+)" to (my order)$/')]
    public function iApplyTransitionToOrder($transition, OrderInterface $order): void
    {
        $this->stateMachineApplier->apply($order, OrderTransitions::IDENTIFIER, $transition);
    }

    #[Given('/^I apply order invoice transition "([^"]+)" to (my order)$/')]
    public function iApplyTransitionToOrderInvoice($transition, OrderInterface $order): void
    {
        $this->stateMachineApplier->apply($order, OrderInvoiceTransitions::IDENTIFIER, $transition);
    }

    #[Given('/^I apply order shipment transition "([^"]+)" to (my order)$/')]
    public function iApplyTransitionToOrderShipment($transition, OrderInterface $order): void
    {
        $this->stateMachineApplier->apply($order, OrderShipmentTransitions::IDENTIFIER, $transition);
    }
}
