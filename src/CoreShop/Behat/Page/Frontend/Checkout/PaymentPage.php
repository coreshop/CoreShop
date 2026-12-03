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

namespace CoreShop\Behat\Page\Frontend\Checkout;

use CoreShop\Bundle\TestBundle\Page\Frontend\AbstractFrontendPage;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use CoreShop\Component\Core\Model\PaymentProviderInterface;

class PaymentPage extends AbstractFrontendPage implements PaymentPageInterface
{
    use FrontendInteractionTrait;

    public function getRouteName(): string
    {
        return 'coreshop_checkout';
    }

    public function selectPaymentProvider(PaymentProviderInterface $paymentProvider): void
    {
        $this->getElement('payment_provider')->selectOption((string) $paymentProvider->getId());
    }

    public function submitStep(): void
    {
        // scrolled to the middle first: a flash message in the corner can cover the button
        $this->clickAndNavigate($this->getElement('submit_payment_step'));
    }

    protected function getAdditionalParameters(): array
    {
        return [
            'stepIdentifier' => 'payment',
        ];
    }

    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'submit_payment_step' => '[data-test-submit-payment-step]',
            'payment_provider' => '[data-test-select-payment-provider]',
        ]);
    }
}
