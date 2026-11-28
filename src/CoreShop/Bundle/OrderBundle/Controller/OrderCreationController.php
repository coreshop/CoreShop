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

use CoreShop\Bundle\OrderBundle\Form\Type\CartCreationType;
use CoreShop\Bundle\ResourceBundle\Controller\PimcoreController;
use CoreShop\Bundle\ResourceBundle\Form\Helper\ErrorSerializer;
use CoreShop\Bundle\WorkflowBundle\Manager\StateMachineManagerInterface;
use CoreShop\Component\Address\Formatter\AddressFormatterInterface;
use CoreShop\Component\Address\Model\AddressInterface;
use CoreShop\Component\Address\Model\CountryInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Customer\Model\CustomerInterface;
use CoreShop\Component\Customer\Repository\CustomerRepositoryInterface;
use CoreShop\Component\Order\Manager\CartManagerInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\OrderSaleTransitions;
use CoreShop\Component\Order\OrderTransitions;
use CoreShop\Component\Order\Processor\CartProcessorInterface;
use CoreShop\Component\Pimcore\DataObject\DataLoader;
use CoreShop\Component\Pimcore\DataObject\InheritanceHelper;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Store\Model\StoreInterface;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Security\User\TokenStorageUserResolver;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Contracts\Service\Attribute\SubscribedService;

class OrderCreationController extends PimcoreController
{
    /**
     * The permission to create a sale, by sale type. Reading customers and calculating a preview
     * needs one of them.
     */
    public const array CREATE_PERMISSIONS = [
        OrderSaleTransitions::TRANSITION_ORDER => 'coreshop_permission_order_create',
        OrderSaleTransitions::TRANSITION_QUOTE => 'coreshop_permission_quote_create',
        OrderSaleTransitions::TRANSITION_CART => 'coreshop_permission_cart_create',
    ];

    protected AddressFormatterInterface $addressFormatter;

    public function getCustomerDetailsAction(
        Request $request,
        CustomerRepositoryInterface $customerRepository,
    ): Response {
        $this->checkPermissionsHasOneOf(self::CREATE_PERMISSIONS);

        $customerId = $this->getParameterFromRequest($request, 'customerId');
        $customer = $customerRepository->find($customerId);

        if (!$customer instanceof CustomerInterface) {
            return $this->viewHandler->handle([
                'success' => false,
                'message' => "Customer with ID '$customerId' not found",
            ]);
        }

        return $this->viewHandler->handle(['success' => true, 'customer' => $this->getDataForObject($customer)]);
    }

    public function salePreviewAction(
        Request $request,
        FactoryInterface $orderFactory,
        FormFactoryInterface $formFactory,
        CartProcessorInterface $cartProcessor,
        ErrorSerializer $errorSerializer,
    ): Response {
        $this->checkPermissionsHasOneOf(self::CREATE_PERMISSIONS);

        /**
         * @var OrderInterface $cart
         */
        $cart = $orderFactory->createNew();
        $cart->setBackendCreated(true);

        $form = $formFactory->createNamed('', CartCreationType::class, $cart, [
            'customer' => $this->getParameterFromRequest($request, 'customer'),
        ]);

        if ($request->getMethod() === 'POST') {
            $handledForm = $form->handleRequest($request);

            $cart = $handledForm->getData();

            // The preview is calculated for a form that is still being filled in, so only what the
            // calculation cannot do without stops it (the store and the currency of the sale).
            if (!$cart instanceof OrderInterface || null === $cart->getStore() || null === $cart->getCurrency()) {
                return $this->viewHandler->handle([
                    'success' => false,
                    'message' => $errorSerializer->serializeErrorFromHandledForm($handledForm),
                ]);
            }

            InheritanceHelper::useInheritedValues(static function () use ($cartProcessor, $cart) {
                $cartProcessor->process($cart);
            });

            $json = $this->getCartDetails($cart);

            return $this->viewHandler->handle(['success' => true, 'data' => $json]);
        }

        return $this->viewHandler->handle(['success' => false, 'message' => 'Method not supported, use POST']);
    }

    public function saleCreationAction(
        Request $request,
        FactoryInterface $orderFactory,
        FormFactoryInterface $formFactory,
        CartManagerInterface $cartManager,
        ErrorSerializer $errorSerializer,
        StateMachineManagerInterface $manager,
    ): Response {
        $type = $this->getParameterFromRequest($request, 'saleType', OrderSaleTransitions::TRANSITION_CART);

        // Orders, quotes and carts each have their own permission to be created
        $this->checkPermission(self::CREATE_PERMISSIONS[is_string($type) ? $type : ''] ?? self::CREATE_PERMISSIONS[OrderSaleTransitions::TRANSITION_ORDER]);

        /**
         * @var OrderInterface $cart
         */
        $cart = $orderFactory->createNew();
        $cart->setBackendCreated(true);

        $form = $formFactory->createNamed('', CartCreationType::class, $cart, [
            'customer' => $this->getParameterFromRequest($request, 'customer'),
        ]);

        if ($request->getMethod() === 'POST') {
            $handledForm = $form->handleRequest($request);

            if (!$handledForm->isValid()) {
                return $this->viewHandler->handle(
                    [
                        'success' => false,
                        'message' => $errorSerializer->serializeErrorFromHandledForm($form),
                    ],
                );
            }

            /**
             * @var OrderInterface $cart
             */
            $cart = $handledForm->getData();
            $cart->setCreationDate(time());

            $cartManager->persistCart($cart);

            // Only apply workflow transitions for order and quote, not for cart
            if ($type !== OrderSaleTransitions::TRANSITION_CART) {
                $workflow = $manager->get($cart, OrderSaleTransitions::IDENTIFIER);
                $orderWorkflow = $manager->get($cart, OrderTransitions::IDENTIFIER);

                if (!$workflow->can($cart, $type)) {
                    throw new HttpException(500);
                }

                InheritanceHelper::useInheritedValues(static function () use ($workflow, $cart, $type, $cartManager, $orderWorkflow) {
                    $workflow->apply($cart, $type);

                    if ($type === OrderSaleTransitions::TRANSITION_ORDER) {
                        //confirm order
                        $orderWorkflow->apply($cart, OrderTransitions::TRANSITION_CONFIRM);
                    }

                    $cartManager->persistCart($cart);
                });
            }

            return $this->viewHandler->handle([
                'success' => true,
                'id' => $cart->getId(),
            ]);
        }

        return $this->viewHandler->handle(['success' => false, 'message' => 'Method not supported, use POST']);
    }

    protected function getCartDetails(OrderInterface $cart): array
    {
        $jsonCart = $this->getDataForObject($cart);

        $jsonCart['id'] = $cart->getId();
        $jsonCart['customer'] = $cart->getCustomer() instanceof CustomerInterface ? $this->getDataForObject($cart->getCustomer()) : null;
        $jsonCart['items'] = $this->getItemDetails($cart);
        $jsonCart['currency'] = $this->getCurrency($cart->getCurrency() ?: $cart->getStore()->getCurrency());
        $jsonCart['baseCurrency'] = $this->getCurrency($cart->getStore()->getCurrency());
        $jsonCart['store'] = $cart->getStore() instanceof StoreInterface ? $this->getStore($cart->getStore()) : null;

        $jsonCart['address'] = [
            'shipping' => $this->getDataForObject($cart->getShippingAddress()),
            'billing' => $this->getDataForObject($cart->getInvoiceAddress()),
        ];
        $this->addressFormatter = $this->container->get('CoreShop\Component\Address\Formatter\AddressFormatter');
        if ($cart->getShippingAddress() instanceof AddressInterface && $cart->getShippingAddress()->getCountry() instanceof CountryInterface
        ) {
            $jsonCart['address_shipping_formatted'] = $this->addressFormatter->formatAddress($cart->getShippingAddress());
        } else {
            $jsonCart['address_shipping_formatted'] = '';
        }

        if ($cart->getInvoiceAddress() instanceof AddressInterface && $cart->getInvoiceAddress()->getCountry() instanceof CountryInterface) {
            $jsonCart['address_billing_formatted'] = $this->addressFormatter->formatAddress($cart->getInvoiceAddress());
        } else {
            $jsonCart['address_billing_formatted'] = '';
        }

        $totals = $this->getCartSummary($cart);

        $jsonCart['summary'] = $totals;

        return $jsonCart;
    }

    protected function getItemDetails(OrderInterface $cart): array
    {
        $items = [];

        foreach ($cart->getItems() as $item) {
            if ($item instanceof OrderItemInterface) {
                $items[] = $this->prepareCartItem($cart, $item);
            }
        }

        return $items;
    }

    protected function prepareCartItem(OrderInterface $cart, OrderItemInterface $item): array
    {
        return [
            'product' => $item->getProduct() ? $item->getProduct()->getId() : 0,
            'productName' => $item->getProduct() ? $item->getProduct()->getName() : '',
            'quantity' => $item->getQuantity(),
            'price' => $item->getItemPrice(),
            'total' => $item->getTotal(),
            'convertedPrice' => $item->getConvertedItemPrice(),
            'convertedTotal' => $item->getConvertedTotal(),
            'customItemPrice' => $item->getCustomItemPrice(),
            'customItemDiscount' => $item->getCustomItemDiscount(),
            'convertedCustomItemPrice' => $item->getConvertedCustomItemPrice(),
        ];
    }

    protected function getCartSummary(OrderInterface $cart): array
    {
        return [
            [
                'key' => 'subtotal',
                'value' => $cart->getSubtotal(true),
                'convertedValue' => $cart->getConvertedSubtotal(true),
            ],
            [
                'key' => 'subtotal_without_tax',
                'value' => $cart->getSubtotal(false),
                'convertedValue' => $cart->getConvertedSubtotal(false),
            ],
            [
                'key' => 'subtotal_tax',
                'value' => $cart->getSubtotalTax(),
                'convertedValue' => $cart->getConvertedSubtotalTax(),
            ],
            [
                'key' => 'discount',
                'value' => -1 * $cart->getDiscount(true),
                'convertedValue' => -1 * $cart->getConvertedDiscount(true),
            ],
            [
                'key' => 'discount_without_tax',
                'value' => -1 * $cart->getDiscount(false),
                'convertedValue' => -1 * $cart->getConvertedDiscount(false),
            ],
            [
                'key' => 'discount_tax',
                'value' => -1 * ($cart->getDiscount(true) - $cart->getDiscount(false)),
                'convertedValue' => -1 * ($cart->getConvertedDiscount(true) - $cart->getConvertedDiscount(false)),
            ],
            [
                'key' => 'total',
                'value' => $cart->getTotal(true),
                'convertedValue' => $cart->getConvertedTotal(true),
            ],
            [
                'key' => 'total_without_tax',
                'value' => $cart->getTotal(false),
                'convertedValue' => $cart->getConvertedTotal(false),
            ],
            [
                'key' => 'total_tax',
                'value' => $cart->getTotalTax(),
                'convertedValue' => $cart->getConvertedTotalTax(),
            ],
        ];
    }

    protected function getCurrency(CurrencyInterface $currency): array
    {
        return [
            'name' => $currency->getName(),
            'symbol' => $currency->getSymbol(),
            'isoCode' => $currency->getIsoCode(),
        ];
    }

    protected function getStore(StoreInterface $store): array
    {
        return [
            'id' => $store->getId(),
            'name' => $store->getName(),
        ];
    }

    protected function getDataForObject($data): array
    {
        if ($data instanceof Concrete) {
            $dataLoader = new DataLoader();

            return $dataLoader->getDataForObject($data);
        }

        return [];
    }

    public function setAddressFormatter(AddressFormatterInterface $addressFormatter): void
    {
        $this->addressFormatter = $this->container->get('CoreShop\Component\Address\Formatter\AddressFormatter');
        //$this->addressFormatter = $addressFormatter;
    }

    protected function getPermission(): string
    {
        return 'coreshop_permission_order_create';
    }

    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
                new SubscribedService('Pimcore\Security\User\TokenStorageUserResolver', TokenStorageUserResolver::class, attributes: new Autowire(service:'Pimcore\Security\User\TokenStorageUserResolver')),
                new SubscribedService('CoreShop\Component\Address\Formatter\AddressFormatter', TokenStorageUserResolver::class, attributes: new Autowire(service:'CoreShop\Component\Address\Formatter\AddressFormatter')),
            ];
    }
}
