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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use CoreShop\Bundle\WorkflowBundle\Manager\StateMachineManager;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Order\OrderInvoiceTransitions;
use CoreShop\Component\Order\OrderPaymentTransitions;
use CoreShop\Component\Order\OrderShipmentTransitions;
use CoreShop\Component\Order\OrderTransitions;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use Webmozart\Assert\Assert;

final class OrderContext implements Context
{
    public function __construct(
        private StateMachineManager $stateMachineManager,
        private ?PaymentRepositoryInterface $paymentRepository = null,
    ) {
    }

    /**
     * What is left to pay with a payment provider (minor units of 100): the payment total minus the completed
     * payments (credit vouchers among them).
     */
    #[Then('/^(the order) amount to pay should be "([^"]+)"$/')]
    public function theOrderAmountToPayShouldBe(OrderInterface $order, string $amount): void
    {
        Assert::notNull($this->paymentRepository);

        $paid = 0;

        foreach ($this->paymentRepository->findForPayable($order) as $payment) {
            if (PaymentInterface::STATE_COMPLETED === $payment->getState()) {
                $paid += $payment->getTotalAmount();
            }
        }

        $actual = (string) max(0, (int) $order->getPaymentTotal() - $paid);

        Assert::same($actual, $amount, sprintf('The amount to pay of the order is %s, expected %s.', $actual, $amount));
    }

    /**
     * Columns: `provider` (identifier, empty for a voucher payment), `voucher` (code of a voucher payment), `amount`
     * (minor units of 100), `state`; oldest first.
     */
    #[Then('/^(the order) should have the payments:$/')]
    public function theOrderShouldHaveThePayments(OrderInterface $order, TableNode $table): void
    {
        Assert::notNull($this->paymentRepository);

        $payments = array_values($this->paymentRepository->findForPayable($order));
        usort($payments, static fn (PaymentInterface $a, PaymentInterface $b): int => (int) $a->getId() <=> (int) $b->getId());

        $actual = array_map(
            static fn (PaymentInterface $payment): array => [
                'provider' => (string) $payment->getPaymentProvider()?->getIdentifier(),
                'voucher' => (string) ($payment->getDetails()['voucher_code'] ?? ''),
                'amount' => (string) $payment->getTotalAmount(),
                'state' => (string) $payment->getState(),
            ],
            $payments,
        );
        $expected = $table->getColumnsHash();
        $actual = array_map(static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []), $actual);

        Assert::same($actual, $expected, sprintf('The order has the payments %s.', json_encode($actual)));
    }

    #[Then('/^there should be one product in (my order)$/')]
    public function thereShouldBeOneProductInTheOrder(OrderInterface $order): void
    {
        Assert::eq(
            count($order->getItems()),
            1,
            sprintf(
                'There should be only one product in the order, but found %d',
                count($order->getItems()),
            ),
        );
    }

    #[Then('/^(the order) total should be "([^"]+)" including tax$/')]
    public function orderTotalShouldBeIncludingTax(OrderInterface $order, $total): void
    {
        Assert::eq(
            $total,
            $order->getTotal(true),
            sprintf(
                'Order total is expected to be %s, but it is %s',
                $total,
                $order->getTotal(true),
            ),
        );
    }

    #[Then('/^(the order) total should be "([^"]+)" excluding tax$/')]
    public function orderTotalShouldBeExcludingTax(OrderInterface $order, $total): void
    {
        Assert::eq(
            $total,
            $order->getTotal(false),
            sprintf(
                'Order total is expected to be %s, but it is %s',
                $total,
                $order->getTotal(false),
            ),
        );
    }

    #[Then('/^(the order) subtotal should be "([^"]+)" including tax$/')]
    public function orderSubtotalShouldBeIncludingTax(OrderInterface $order, $total): void
    {
        Assert::eq(
            $total,
            $order->getSubtotal(true),
            sprintf(
                'Order subtotal is expected to be %s, but it is %s',
                $total,
                $order->getSubtotal(true),
            ),
        );
    }

    #[Then('/^(the order) subtotal should be "([^"]+)" excluding tax$/')]
    public function orderSubtotalShouldBeExcludingTax(OrderInterface $order, $total): void
    {
        Assert::eq(
            $total,
            $order->getSubtotal(false),
            sprintf(
                'Order subtotal is expected to be %s, but it is %s',
                $total,
                $order->getSubtotal(false),
            ),
        );
    }

    #[Then('/^(the order) total tax should be "([^"]+)"$/')]
    public function orderTotalTaxShouldBe(OrderInterface $order, $total): void
    {
        Assert::eq(
            $total,
            $order->getTotalTax(),
            sprintf(
                'Order total tax is expected to be %s, but it is %s',
                $total,
                $order->getTotalTax(),
            ),
        );
    }

    #[Then('/^(the order) should weigh ([^"]+)kg$/')]
    public function orderShouldWeigh(OrderInterface $order, $kg): void
    {
        Assert::eq(
            $kg,
            $order->getWeight(),
            sprintf(
                'Order is expected to weigh %skg, but it weighs %skg',
                $kg,
                $order->getWeight(),
            ),
        );
    }

    #[Then('/^(the order) shipping should be "([^"]+)" including tax$/')]
    public function orderShippingShouldBeIncludingTax(OrderInterface $order, $shipping): void
    {
        Assert::eq(
            $shipping,
            $order->getShipping(true),
            sprintf(
                'Order shipping is expected to be %s, but it is %s',
                $shipping,
                $order->getShipping(true),
            ),
        );
    }

    #[Then('/^(the order) shipping should be "([^"]+)" excluding tax$/')]
    public function orderShippingShouldBeExcludingTax(OrderInterface $order, $shipping): void
    {
        Assert::eq(
            $shipping,
            $order->getShipping(false),
            sprintf(
                'Order shipping is expected to be %s, but it is %s',
                $shipping,
                $order->getShipping(false),
            ),
        );
    }

    #[Then('/^(the order) shipping tax rate should be "([^"]+)"$/')]
    public function orderShippingTaxShouldBe(OrderInterface $order, $shippingTaxRate): void
    {
        Assert::eq(
            $shippingTaxRate,
            $order->getShippingTaxRate(),
            sprintf(
                'Order shipping tax rate is expected to be %s, but it is %s',
                $shippingTaxRate,
                $order->getShippingTaxRate(),
            ),
        );
    }

    #[Then('/^(the order) state should be "([^"]+)"$/')]
    public function orderStateShouldBeState(OrderInterface $order, $state): void
    {
        Assert::eq(
            $order->getOrderState(),
            $state,
            sprintf(
                'Expected order state to be "%s", but order is in state "%s"',
                $state,
                $order->getOrderState(),
            ),
        );
    }

    #[Then('/^(the order) payment state should be "([^"]+)"$/')]
    public function orderPaymentStateShouldBeState(OrderInterface $order, $state): void
    {
        Assert::eq(
            $order->getPaymentState(),
            $state,
            sprintf(
                'Expected payment state to be "%s", but order is in state "%s"',
                $state,
                $order->getPaymentState(),
            ),
        );
    }

    #[Then('/^(the order) shipping state should be "([^"]+)"$/')]
    public function orderShippingStateShouldBeState(OrderInterface $order, $state): void
    {
        Assert::eq(
            $order->getShippingState(),
            $state,
            sprintf(
                'Expected shipping state to be "%s", but order is in state "%s"',
                $state,
                $order->getShippingState(),
            ),
        );
    }

    #[Then('/^(the order) invoice state should be "([^"]+)"$/')]
    public function orderInvoiceStateShouldBeState(OrderInterface $order, $state): void
    {
        Assert::eq(
            $order->getInvoiceState(),
            $state,
            sprintf(
                'Expected invoice state to be "%s", but order is in state "%s"',
                $state,
                $order->getInvoiceState(),
            ),
        );
    }

    #[Then('/^I should not be able to apply transition "([^"]+)" to (my order)$/')]
    public function iShouldNotBeAbleToApplyTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderTransitions::IDENTIFIER);

        Assert::false($workflow->can($order, $transition));
    }

    #[Then('/^I should be able to apply transition "([^"]+)" to (my order)$/')]
    public function iShouldBeAbleToApplyTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderTransitions::IDENTIFIER);

        Assert::true($workflow->can($order, $transition));
    }

    #[Then('/^I should not be able to apply payment transition "([^"]+)" to (my order)$/')]
    public function iShouldNotBeAbleToApplyPaymentTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderPaymentTransitions::IDENTIFIER);

        Assert::false($workflow->can($order, $transition));
    }

    #[Then('/^I should be able to apply payment transition "([^"]+)" to (my order)$/')]
    public function iShouldBeAbleToApplyPaymentTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderPaymentTransitions::IDENTIFIER);

        Assert::true($workflow->can($order, $transition));
    }

    #[Then('/^I should not be able to apply shipping transition "([^"]+)" to (my order)$/')]
    public function iShouldNotBeAbleToApplyShippingTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderShipmentTransitions::IDENTIFIER);

        Assert::false($workflow->can($order, $transition));
    }

    #[Then('/^I should be able to apply shipping transition "([^"]+)" to (my order)$/')]
    public function iShouldBeAbleToApplyShippingTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderShipmentTransitions::IDENTIFIER);

        Assert::true($workflow->can($order, $transition));
    }

    #[Then('/^I should not be able to apply invoice transition "([^"]+)" to (my order)$/')]
    public function iShouldNotBeAbleToApplyInvoiceTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderInvoiceTransitions::IDENTIFIER);

        Assert::false($workflow->can($order, $transition));
    }

    #[Then('/^I should be able to apply invoice transition "([^"]+)" to (my order)$/')]
    public function iShouldBeAbleToApplyInvoiceTransition($transition, OrderInterface $order): void
    {
        $workflow = $this->stateMachineManager->get($order, OrderInvoiceTransitions::IDENTIFIER);

        Assert::true($workflow->can($order, $transition));
    }

    #[Then('/^(the order) should be immutable$/')]
    public function theOrderShouldBeImmutable(OrderInterface $order): void
    {
        Assert::true(
            $order->isImmutable(),
            'Order is mutable, but should be immutable!',
        );

        foreach ($order->getItems() as $item) {
            Assert::true(
                $item->isImmutable(),
                'Order Item is mutable, but should be immutable!',
            );
        }
    }
}
