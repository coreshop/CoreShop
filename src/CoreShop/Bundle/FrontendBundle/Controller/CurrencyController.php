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

use CoreShop\Component\Core\Context\ShopperContextInterface;
use CoreShop\Component\Core\Currency\CurrencyStorageInterface;
use CoreShop\Component\Core\Model\CurrencyInterface;
use CoreShop\Component\Core\Repository\CurrencyRepositoryInterface;
use CoreShop\Component\Order\Context\CartContextInterface;
use CoreShop\Component\Order\Manager\CartManagerInterface;
use CoreShop\Component\Store\Context\StoreContextInterface;
use CoreShop\Component\Store\Model\StoreInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\SubscribedService;

class CurrencyController extends FrontendController
{
    public const string SWITCH_TOKEN_ID = 'coreshop_switch_currency';

    public function widgetAction(Request $request): Response
    {
        $currencies = $this->container->get('coreshop.repository.currency')->findActiveForStore($this->container->get(ShopperContextInterface::class)->getStore());

        return $this->render($this->getTemplateConfigurator()->findTemplate('Currency/_widget.html'), [
            'currencies' => $currencies,
        ]);
    }

    /**
     * Switches the currency of the store for the visitor (cookie) and the cart. A POST form of the currency widget with
     * the token `coreshop_switch_currency` (since 2026.4; it was a GET link, which any other site could follow for the
     * visitor). Only the currencies the store offers can be chosen. Leads back to the page the form was on.
     */
    public function switchAction(Request $request): Response
    {
        $this->denyAccessUnlessGranted('CORESHOP_CURRENCY_SWITCH');

        $currencyCode = $this->getParameterFromRequest($request, 'currencyCode');
        $currency = $this->getCurrencyRepository()->getByCode($currencyCode);
        $store = $this->container->get(StoreContextInterface::class)->getStore();

        // a currency the store does not offer was set on the cart before, while the prices stayed in another one
        if (!$currency instanceof CurrencyInterface || !$this->isOfferedByStore($currency, $store)) {
            throw $this->createNotFoundException();
        }

        $response = new RedirectResponse($this->getRedirectTarget($request));

        if (!$this->isCsrfTokenValid(self::SWITCH_TOKEN_ID, (string) $request->request->get('_token'))) {
            $this->addFlash('coreshop_global_error', $this->container->get('translator')->trans('coreshop.ui.error.invalid_csrf_token'));

            return $response;
        }

        $cartManager = $this->container->get(CartManagerInterface::class);
        $cartContext = $this->container->get(CartContextInterface::class);
        $cart = $cartContext->getCart();

        $this->container->get(CurrencyStorageInterface::class)->set($store, $currency);

        $cart->setCurrency($currency);

        if ($cart->hasItems()) {
            $cartManager->persistCart($cart);
        }

        return $response;
    }

    private function isOfferedByStore(CurrencyInterface $currency, StoreInterface $store): bool
    {
        foreach ($this->getCurrencyRepository()->findActiveForStore($store) as $offered) {
            if ($offered->getId() === $currency->getId()) {
                return true;
            }
        }

        return false;
    }

    /**
     * The page the visitor switched on (referer of the same host), else the homepage of the shop.
     */
    private function getRedirectTarget(Request $request): string
    {
        $referer = $request->headers->get('referer');

        if (is_string($referer) && parse_url($referer, \PHP_URL_HOST) === $request->getHost()) {
            return $referer;
        }

        return $this->generateUrl('coreshop_index');
    }

    protected function getCurrencyRepository(): CurrencyRepositoryInterface
    {
        return $this->container->get('coreshop.repository.currency');
    }

    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            new SubscribedService('coreshop.repository.currency', CurrencyRepositoryInterface::class),
            new SubscribedService(StoreContextInterface::class, StoreContextInterface::class),
            new SubscribedService(CurrencyStorageInterface::class, CurrencyStorageInterface::class),
            new SubscribedService(CartManagerInterface::class, CartManagerInterface::class),
            new SubscribedService(CartContextInterface::class, CartContextInterface::class),
        ]);
    }
}
