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

namespace CoreShop\Bundle\CoreBundle\Checkout\Step;

use CoreShop\Bundle\CoreBundle\Form\Type\Checkout\SummaryType;
use CoreShop\Bundle\WorkflowBundle\Manager\StateMachineManagerInterface;
use CoreShop\Component\Core\Model\CustomerInterface;
use CoreShop\Component\Order\Checkout\CheckoutException;
use CoreShop\Component\Order\Checkout\CheckoutStepInterface;
use CoreShop\Component\Order\Checkout\RedirectCheckoutStepInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\OrderSaleTransitions;
use Symfony\Component\Form\ClickableInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class SummaryCheckoutStep implements CheckoutStepInterface, RedirectCheckoutStepInterface
{
    /**
     * CSRF token id that `coreshop_checkout_do` (placing the order) checks.
     */
    public const string CHECKOUT_DO_TOKEN_ID = 'coreshop_checkout_do';

    public function __construct(
        private FormFactoryInterface $formFactory,
        private RouterInterface $router,
        private ?CsrfTokenManagerInterface $csrfTokenManager = null,
        private ?StateMachineManagerInterface $stateMachineManager = null,
    ) {
    }

    public function getIdentifier(): string
    {
        return 'summary';
    }

    public function doAutoForward(OrderInterface $cart): bool
    {
        return false;
    }

    /**
     * Called after commitStep() accepted the submitted summary form (CSRF token and terms checked):
     * "submitOrder" goes on to placing the order with a CSRF token for `coreshop_checkout_do`, "submitQuote"
     * turns the cart into a quote right here (the route `coreshop_cart_create_quote` only takes POST requests
     * with its own token).
     */
    public function getResponse(OrderInterface $cart, Request $request): RedirectResponse
    {
        $form = $this->createForm($request, $cart);
        $submitOrder = $form->get('submitOrder');

        if ($submitOrder instanceof ClickableInterface && $submitOrder->isClicked()) {
            $parameters = null !== $this->csrfTokenManager ?
                ['_token' => $this->csrfTokenManager->getToken(self::CHECKOUT_DO_TOKEN_ID)->getValue()] :
                [];

            return new RedirectResponse($this->router->generate('coreshop_checkout_do', $parameters));
        }

        // A quote is shown to a logged-in customer only (QuoteController): a guest would lose the cart to a quote
        // nobody can open. The summary offers guests no quote button; a crafted request stays on the summary.
        if (!$cart->getCustomer() instanceof CustomerInterface || null === $cart->getCustomer()->getUser()) {
            return new RedirectResponse($this->router->generate('coreshop_checkout', ['stepIdentifier' => $this->getIdentifier()]));
        }

        if (null !== $this->stateMachineManager) {
            $workflow = $this->stateMachineManager->get($cart, OrderSaleTransitions::IDENTIFIER);

            if ($workflow->can($cart, OrderSaleTransitions::TRANSITION_QUOTE)) {
                $workflow->apply($cart, OrderSaleTransitions::TRANSITION_QUOTE);

                return new RedirectResponse($this->router->generate('coreshop_quote_detail', ['quote' => $cart->getId()]));
            }
        }

        return new RedirectResponse($this->router->generate('coreshop_cart_summary'));
    }

    public function validate(OrderInterface $cart): bool
    {
        return true;
    }

    public function commitStep(OrderInterface $cart, Request $request): bool
    {
        $form = $this->createForm($request, $cart);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                return true;
            }

            throw new CheckoutException('Summary Form is invalid', 'coreshop.ui.error.coreshop_checkout_summary_form_invalid');
        }

        return false;
    }

    public function prepareStep(OrderInterface $cart, Request $request): array
    {
        return ['form' => $this->createForm($request, $cart)->createView()];
    }

    private function createForm(Request $request, OrderInterface $cart): FormInterface
    {
        $form = $this->formFactory->createNamed('coreshop', SummaryType::class, $cart);

        if ($request->isMethod('post')) {
            $form = $form->handleRequest($request);
        }

        return $form;
    }
}
