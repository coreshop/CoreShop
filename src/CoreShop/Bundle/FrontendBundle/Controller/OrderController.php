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

namespace CoreShop\Bundle\FrontendBundle\Controller;

use CoreShop\Bundle\CoreBundle\Form\Type\Order\PaymentType;
use CoreShop\Bundle\WorkflowBundle\Manager\StateMachineManagerInterface;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Core\Model\OrderItemInterface;
use CoreShop\Component\Core\Payment\VoucherCreditPaymentManagerInterface;
use CoreShop\Component\Order\Cart\CartModifierInterface;
use CoreShop\Component\Order\Context\CartContextInterface;
use CoreShop\Component\Order\Factory\OrderItemFactoryInterface;
use CoreShop\Component\Order\Manager\CartManagerInterface;
use CoreShop\Component\Order\Model\PurchasableInterface;
use CoreShop\Component\Order\OrderTokenAccessInterface;
use CoreShop\Component\Order\OrderTransitions;
use CoreShop\Component\Order\Repository\OrderRepositoryInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\ClickableInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\SubscribedService;

class OrderController extends FrontendController
{
    public function reviseAction(Request $request): Response
    {
        $token = $this->getParameterFromRequest($request, 'token');
        $payment = null;

        $order = $this->getOrderRepository()->findOneBy(['token' => $token]);

        if (!$order instanceof OrderInterface) {
            throw $this->createNotFoundException();
        }

        // past the lifetime of the order token (core_shop_order.order_token_lifetime) the page is gone, as for an
        // unknown token
        if (!$this->container->get(OrderTokenAccessInterface::class)->isAccessible($order)) {
            throw $this->createNotFoundException();
        }

        $paymentId = $request->query->get('paymentId');

        foreach ($this->getPaymentRepository()->findForPayable($order) as $orderPayment) {
            // a completed voucher payment (credit voucher) paid a part of the order only, the rest is paid here
            if ($orderPayment->getState() === PaymentInterface::STATE_COMPLETED && !$this->container->get(VoucherCreditPaymentManagerInterface::class)->isVoucherCreditPayment($orderPayment)) {
                $this->addFlash('error', $this->container->get('translator')->trans('coreshop.ui.error.order_already_paid'));

                return $this->redirectToRoute('coreshop_index');
            }

            if (null !== $paymentId && (string) $orderPayment->getId() === (string) $paymentId) {
                $payment = $orderPayment;
            }
        }

        $form = $this->getFormFactory()->createNamed('coreshop', PaymentType::class, $order, [
            'payment_subject' => $order,
        ]);

        if ($request->isMethod('post')) {
            $form = $form->handleRequest($request);

            $cancelButton = $form->get('cancel');

            if ($cancelButton instanceof ClickableInterface && $form->isSubmitted() && $cancelButton->isClicked()) {
                // The payment fields need no value to cancel; the form's own errors (CSRF token) must be absent.
                if (count($form->getErrors()) > 0) {
                    $this->addFlash('error', $this->container->get('translator')->trans('coreshop.ui.error.invalid_csrf_token'));

                    return $this->redirectToRoute('coreshop_order_revise', ['token' => $token]);
                }

                $workflow = $this->container->get(StateMachineManagerInterface::class)->get($order, OrderTransitions::IDENTIFIER);

                if ($workflow->can($order, OrderTransitions::TRANSITION_CANCEL)) {
                    $workflow->apply($order, OrderTransitions::TRANSITION_CANCEL);
                    $this->restoreCart($order);
                    $this->addFlash('success', $this->container->get('translator')->trans('coreshop.ui.order.revise.cancelled'));
                } else {
                    $this->addFlash('error', $this->container->get('translator')->trans('coreshop.ui.order_revise_payment_change_not_allowed'));
                }

                return $this->redirectToRoute('coreshop_cart_summary');
            }

            if ($form->isValid()) {
                $order = $form->getData();
                $order->save();

                return $this->redirectToRoute('coreshop_order_revise_pay', ['token' => $token]);
            }
        }

        $args = [
            'order' => $order,
            'payment' => $payment,
            'form' => $form->createView(),
        ];

        return $this->render($this->getTemplateConfigurator()->findTemplate('Order/revise.html'), $args);
    }

    /**
     * "Cancel order and restore cart": the items of the cancelled order (gift items excepted, the cart price rules
     * add them again) go back into the current cart, so the customer can change it and check out again.
     */
    protected function restoreCart(OrderInterface $order): void
    {
        $cart = $this->container->get(CartContextInterface::class)->getCart();

        foreach ($order->getItems() as $item) {
            if (!$item instanceof OrderItemInterface || $item->getIsGiftItem()) {
                continue;
            }

            $product = $item->getProduct();

            if (!$product instanceof PurchasableInterface) {
                continue;
            }

            $cartItem = $this->container->get('coreshop.factory.order_item')->createWithPurchasable($product);
            $cartItem->setQuantity($item->getQuantity());

            if ($cartItem instanceof OrderItemInterface && $item->hasUnitDefinition()) {
                $cartItem->setUnitDefinition($item->getUnitDefinition());
            }

            $this->container->get(CartModifierInterface::class)->addToList($cart, $cartItem);
        }

        $this->container->get(CartManagerInterface::class)->persistCart($cart);
    }

    protected function getOrderRepository(): OrderRepositoryInterface
    {
        return $this->container->get('coreshop.repository.order');
    }

    private function getPaymentRepository(): PaymentRepositoryInterface
    {
        return $this->container->get('coreshop.repository.payment');
    }

    protected function getFormFactory(): FormFactoryInterface
    {
        return $this->container->get('form.factory');
    }

    public static function getSubscribedServices(): array
    {
        return array_merge(
            parent::getSubscribedServices(),
            [
                'coreshop.repository.order' => OrderRepositoryInterface::class,
                'coreshop.repository.payment' => PaymentRepositoryInterface::class,
                StateMachineManagerInterface::class => StateMachineManagerInterface::class,
                VoucherCreditPaymentManagerInterface::class => VoucherCreditPaymentManagerInterface::class,
                CartModifierInterface::class => CartModifierInterface::class,
                CartManagerInterface::class => CartManagerInterface::class,
                OrderTokenAccessInterface::class => OrderTokenAccessInterface::class,
                new SubscribedService('coreshop.factory.order_item', OrderItemFactoryInterface::class, attributes: new Autowire(service: 'coreshop.factory.order_item')),
            ],
        );
    }
}
