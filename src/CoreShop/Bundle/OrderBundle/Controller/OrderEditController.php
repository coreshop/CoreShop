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

namespace CoreShop\Bundle\OrderBundle\Controller;

use CoreShop\Bundle\OrderBundle\DTO\AddMultipleToCartInterface;
use CoreShop\Bundle\OrderBundle\DTO\AddToCartInterface;
use CoreShop\Bundle\OrderBundle\Factory\AddMultipleToCartFactoryInterface;
use CoreShop\Bundle\OrderBundle\Factory\AddToCartFactoryInterface;
use CoreShop\Bundle\OrderBundle\Form\Type\AddMultipleToCartType;
use CoreShop\Bundle\OrderBundle\Form\Type\EditCartType;
use CoreShop\Bundle\ResourceBundle\Controller\PimcoreController;
use CoreShop\Bundle\ResourceBundle\Form\Helper\ErrorSerializer;
use CoreShop\Bundle\ResourceBundle\Pimcore\Repository\StackRepositoryInterface;
use CoreShop\Component\Order\Cart\CartModifier;
use CoreShop\Component\Order\Factory\OrderItemFactoryInterface;
use CoreShop\Component\Order\Manager\CartManagerInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\Model\PurchasableInterface;
use CoreShop\Component\Order\OrderEditPossibleInterface;
use CoreShop\Component\Order\Repository\OrderItemRepositoryInterface;
use CoreShop\Component\Order\Repository\OrderRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

class OrderEditController extends PimcoreController
{
    public function editItemsAction(
        Request $request,
        OrderRepositoryInterface $orderRepository,
        FormFactoryInterface $formFactory,
        ErrorSerializer $errorSerializer,
        CartManagerInterface $cartManager,
        OrderEditPossibleInterface $orderEditPossible,
    ): JsonResponse {
        $this->isGrantedOr403();

        $cartId = $this->getParameterFromRequest($request, 'id');
        $cart = $orderRepository->find($cartId);

        if (!$cart instanceof OrderInterface) {
            return $this->viewHandler->handle(
                ['success' => false, 'message' => "Order with ID '$cartId' not found"],
            );
        }

        $this->denyUnlessEditable($orderEditPossible, $cart);

        $form = $formFactory->createNamed('', EditCartType::class, $cart);

        if (!$request->isMethod('post')) {
            throw new MethodNotAllowedHttpException(['post']);
        }

        $form->handleRequest($request);

        if (!$form->isValid()) {
            return $this->viewHandler->handle([
                'success' => false,
                'message' => $errorSerializer->serializeErrorFromHandledForm($form),
            ]);
        }

        $cart = $form->getData();

        $cartManager->persistCart($cart);

        return $this->viewHandler->handle(['success' => true]);
    }

    public function addItemsAction(
        Request $request,
        OrderRepositoryInterface $orderRepository,
        // The stack repository of everything that can be purchased (products, ...) and the factory
        // of order items have no autowiring alias: the arguments name their services.
        #[Autowire(service: 'coreshop.repository.stack.purchasable')]
        StackRepositoryInterface $purchasableStackRepository,
        #[Autowire(service: 'coreshop.factory.order_item')]
        OrderItemFactoryInterface $orderItemFactory,
        AddToCartFactoryInterface $addToCartFactory,
        AddMultipleToCartFactoryInterface $addMultipleToCartFactory,
        FormFactoryInterface $formFactory,
        ErrorSerializer $errorSerializer,
        CartManagerInterface $cartManager,
        CartModifier $cartModifier,
        OrderEditPossibleInterface $orderEditPossible,
    ): JsonResponse {
        $this->isGrantedOr403();

        $cartId = $this->getParameterFromRequest($request, 'id');
        $cart = $orderRepository->find($cartId);

        if (!$cart instanceof OrderInterface) {
            return $this->viewHandler->handle(
                ['success' => false, 'message' => "Order with ID '$cartId' not found"],
            );
        }

        $this->denyUnlessEditable($orderEditPossible, $cart);

        $commands = [];

        foreach ($this->getParameterFromRequest($request, 'items', []) as $product) {
            $productId = $product['cartItem']['purchasable'];

            $product = $purchasableStackRepository->find($productId);

            if (!$product instanceof PurchasableInterface) {
                return new JsonResponse([
                    'success' => false,
                ]);
            }

            $cartItem = $orderItemFactory->createWithPurchasable($product);

            $commands[] = $this->createAddToCart($addToCartFactory, $cart, $cartItem);
        }

        $addMultipleAddToCarts = $this->createMultipleAddToCart($addMultipleToCartFactory, $commands);

        $form = $formFactory->createNamed('', AddMultipleToCartType::class, $addMultipleAddToCarts);

        if ($request->isMethod('POST')) {
            if ($form->handleRequest($request)->isValid()) {
                /**
                 * @var AddMultipleToCartInterface $addsToCart
                 */
                $addsToCart = $form->getData();

                foreach ($addsToCart->getItems() as $addToCart) {
                    $cartModifier->addToList(
                        $addToCart->getCart(),
                        $addToCart->getCartItem(),
                    );
                }

                $cartManager->persistCart($cart);

                return $this->viewHandler->handle(['success' => true]);
            }

            return new JsonResponse([
                'success' => false,
                'message' => $errorSerializer->serializeErrorFromHandledForm($form),
            ]);
        }

        return $this->viewHandler->handle(['success' => true]);
    }

    public function removeItemAction(
        Request $request,
        OrderRepositoryInterface $orderRepository,
        OrderItemRepositoryInterface $orderItemRepository,
        CartManagerInterface $cartManager,
        CartModifier $cartModifier,
        OrderEditPossibleInterface $orderEditPossible,
    ): JsonResponse {
        $this->isGrantedOr403();

        $cartId = $this->getParameterFromRequest($request, 'id');
        $cart = $orderRepository->find($cartId);

        if (!$cart instanceof OrderInterface) {
            return $this->viewHandler->handle(
                ['success' => false, 'message' => "Order with ID '$cartId' not found"],
            );
        }

        $this->denyUnlessEditable($orderEditPossible, $cart);

        $cartItemId = $this->getParameterFromRequest($request, 'cartItem');
        $cartItem = $orderItemRepository->find($cartItemId);

        if (!$cartItem instanceof OrderItemInterface) {
            return $this->viewHandler->handle(
                ['success' => false, 'message' => "Order Item with ID '$cartItemId' not found"],
            );
        }

        if ($cartItem->getOrder()->getId() !== $cart->getId()) {
            return $this->viewHandler->handle(
                ['success' => false, 'message' => 'Not allowed'],
            );
        }

        $cartModifier->removeFromList($cart, $cartItem);
        $cartManager->persistCart($cart);

        return $this->viewHandler->handle(['success' => true]);
    }

    protected function createMultipleAddToCart(
        AddMultipleToCartFactoryInterface $addMultipleToCartFactory,
        array $addToCarts,
    ): AddMultipleToCartInterface {
        return $addMultipleToCartFactory->createWithMultipleAddToCarts($addToCarts);
    }

    protected function createAddToCart(
        AddToCartFactoryInterface $addToCartFactory,
        OrderInterface $cart,
        OrderItemInterface $item,
    ): AddToCartInterface {
        return $addToCartFactory->createWithCartAndCartItem($cart, $item);
    }

    /**
     * Editing the items of a sale is an opt-in (`core_shop_order.allow_order_edit`), and even then
     * a paid, cancelled or completed order cannot be edited: the same decision the sale detail
     * shows as `editable` ({@see OrderEditPossibleInterface}).
     */
    protected function denyUnlessEditable(OrderEditPossibleInterface $orderEditPossible, OrderInterface $order): void
    {
        if (!$orderEditPossible->isOrderEditable($order)) {
            throw $this->createAccessDeniedHttpException(sprintf('The items of the sale with ID "%s" cannot be edited.', (string) $order->getId()));
        }
    }

    protected function getPermission(): string
    {
        return 'coreshop_permission_order_detail';
    }
}
