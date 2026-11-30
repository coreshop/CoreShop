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
use Behat\Step\When;
use CoreShop\Bundle\OrderBundle\Events;
use CoreShop\Bundle\WorkflowBundle\Applier\StateMachineApplierInterface;
use CoreShop\Component\Order\InvoiceStates;
use CoreShop\Component\Order\InvoiceTransitions;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderInvoiceInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\Model\OrderShipmentInterface;
use CoreShop\Component\Order\Notes;
use CoreShop\Component\Order\OrderInvoiceTransitions;
use CoreShop\Component\Order\OrderSaleStates;
use CoreShop\Component\Order\OrderShipmentTransitions;
use CoreShop\Component\Order\OrderTransitions;
use CoreShop\Component\Order\Repository\OrderRepositoryInterface;
use CoreShop\Component\Order\ShipmentStates;
use CoreShop\Component\Order\ShipmentTransitions;
use CoreShop\Component\Order\Transformer\OrderDocumentTransformerInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\PaymentTransitions;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use CoreShop\Component\Pimcore\DataObject\NoteServiceInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Pimcore\Cache\RuntimeCache;
use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\Workflow\Registry;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Webmozart\Assert\Assert;

/**
 * What the shop's staff does with an order the customer placed in the storefront, the way the backend does it
 * (documents through the transformers, workflow transitions, comments through the note service): the latest order
 * of a customer, found by email.
 */
final class OrderAdministrationContext implements Context
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private PaymentRepositoryInterface $paymentRepository,
        private OrderDocumentTransformerInterface $shipmentTransformer,
        private FactoryInterface $orderShipmentFactory,
        private OrderDocumentTransformerInterface $invoiceTransformer,
        private FactoryInterface $orderInvoiceFactory,
        private StateMachineApplierInterface $stateMachineApplier,
        private Registry $workflowRegistry,
        private NoteServiceInterface $noteService,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * A shipment of every item of the order, then shipped (the order's shipping state follows).
     */
    #[When('/^the shop (?:ships|has shipped) the order of ("[^"]+")$/')]
    public function theShopShipsTheOrderOf(string $email): void
    {
        $order = $this->getOrder($email);
        $this->applyIfPossible($order, OrderShipmentTransitions::IDENTIFIER, OrderShipmentTransitions::TRANSITION_REQUEST_SHIPMENT);

        /** @var OrderShipmentInterface $shipment */
        $shipment = $this->orderShipmentFactory->createNew();
        $shipment->setState(ShipmentStates::STATE_NEW);
        $shipment = $this->shipmentTransformer->transform($order, $shipment, $this->allItems($order));

        $this->stateMachineApplier->apply($shipment, ShipmentTransitions::IDENTIFIER, ShipmentTransitions::TRANSITION_SHIP);
    }

    /**
     * An invoice of every item of the order, then completed.
     */
    #[When('/^the shop (?:invoices|has invoiced) the order of ("[^"]+")$/')]
    public function theShopInvoicesTheOrderOf(string $email): void
    {
        $order = $this->getOrder($email);
        $this->applyIfPossible($order, OrderInvoiceTransitions::IDENTIFIER, OrderInvoiceTransitions::TRANSITION_REQUEST_INVOICE);

        /** @var OrderInvoiceInterface $invoice */
        $invoice = $this->orderInvoiceFactory->createNew();
        $invoice->setState(InvoiceStates::STATE_NEW);
        $invoice = $this->invoiceTransformer->transform($order, $invoice, $this->allItems($order));

        $this->stateMachineApplier->apply($invoice, InvoiceTransitions::IDENTIFIER, InvoiceTransitions::TRANSITION_COMPLETE);
    }

    /**
     * The open payment of the payment provider gets completed (the money arrived), as a payment provider's
     * notification or the staff would do it.
     */
    #[When('/^the shop receives the payment of the order of ("[^"]+")$/')]
    public function theShopReceivesThePaymentOfTheOrderOf(string $email): void
    {
        $order = $this->getOrder($email);

        foreach ($this->paymentRepository->findForPayable($order) as $payment) {
            if (!$payment instanceof PaymentInterface || null === $payment->getPaymentProvider()) {
                continue;
            }

            foreach ([PaymentTransitions::TRANSITION_PROCESS, PaymentTransitions::TRANSITION_COMPLETE] as $transition) {
                $this->applyIfPossible($payment, PaymentTransitions::IDENTIFIER, $transition);
            }

            return;
        }

        throw new \RuntimeException(sprintf('The order of "%s" has no payment of a payment provider.', $email));
    }

    #[When('/^the shop cancels the order of ("[^"]+")$/')]
    public function theShopCancelsTheOrderOf(string $email): void
    {
        $this->stateMachineApplier->apply($this->getOrder($email), OrderTransitions::IDENTIFIER, OrderTransitions::TRANSITION_CANCEL);
    }

    /**
     * Like the comment form of the order in the backend (`OrderCommentController::addAction`): a note of the type
     * `order_comment`, "submit as email" checked or not.
     */
    #[When('/^the shop comments "([^"]+)" on the order of ("[^"]+")( and mails the comment to the customer)?$/')]
    public function theShopCommentsOnTheOrderOf(string $comment, string $email, string $submitAsEmail = ''): void
    {
        $order = $this->getOrder($email);
        $submit = '' !== $submitAsEmail;

        $note = $this->noteService->createPimcoreNoteInstance($order, Notes::NOTE_ORDER_COMMENT);
        $note->setTitle('Order Comment');
        $note->setDescription(nl2br($comment));
        $note->addData('submitAsEmail', 'bool', $submit);

        $this->noteService->storeNote($note, ['order' => $order, 'submitAsEmail' => $submit]);
    }

    /**
     * The event of saving an order edited in the backend (`OrderController`, items and addresses changed).
     */
    #[When('/^the shop saves the order of ("[^"]+") after editing it in the backend$/')]
    public function theShopSavesTheOrderAfterEditing(string $email): void
    {
        $order = $this->getOrder($email);

        $this->eventDispatcher->dispatch(new GenericEvent($order, ['order' => $order]), Events::ORDER_BACKEND_UPDATE_SAVE);
    }

    /**
     * Like the backend: the order-level request transitions (`request_shipment`, `request_invoice`) only where the
     * workflow allows them.
     */
    private function applyIfPossible(object $subject, string $workflowName, string $transition): void
    {
        if ($this->workflowRegistry->get($subject, $workflowName)->can($subject, $transition)) {
            $this->stateMachineApplier->apply($subject, $workflowName, $transition);
        }
    }

    private function getOrder(string $email): OrderInterface
    {
        RuntimeCache::clear();

        $email = trim($email, '"');
        $orders = array_values(array_filter(
            $this->orderRepository->findAll(),
            static fn (mixed $order): bool => $order instanceof OrderInterface &&
                OrderSaleStates::STATE_ORDER === $order->getSaleState() &&
                $order->getCustomer()?->getEmail() === $email,
        ));
        usort($orders, static fn (OrderInterface $a, OrderInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

        Assert::notEmpty($orders, sprintf('There is no order of "%s".', $email));

        return $orders[0];
    }

    /**
     * @return list<array{orderItemId: int, quantity: float}>
     */
    private function allItems(OrderInterface $order): array
    {
        return array_values(array_map(
            static fn (OrderItemInterface $item): array => ['orderItemId' => (int) $item->getId(), 'quantity' => (float) $item->getQuantity()],
            array_filter($order->getItems() ?? [], static fn (mixed $item): bool => $item instanceof OrderItemInterface),
        ));
    }
}
