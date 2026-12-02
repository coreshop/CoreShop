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

class ShippingPage extends AbstractFrontendPage implements ShippingPageInterface
{
    use FrontendInteractionTrait;

    public function getRouteName(): string
    {
        return 'coreshop_checkout';
    }

    public function submitStep(): void
    {
        // scrolled to the middle first: a flash message in the corner can cover the button
        $this->clickAndNavigate($this->getElement('submit_shipping_step'));
    }

    public function getCarriers(): array
    {
        $inputs = $this->getSession()->getPage()->findAll('css', '[data-test-carrier-label]');

        $carriers = [];

        foreach ($inputs as $input) {
            $carriers[] = trim($input->getText());
        }

        return $carriers;
    }

    protected function getAdditionalParameters(): array
    {
        return [
            'stepIdentifier' => 'shipping',
        ];
    }

    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'submit_shipping_step' => '[data-test-submit-shipping-step]',
        ]);
    }
}
