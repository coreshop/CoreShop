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

class SummaryPage extends AbstractFrontendPage implements SummaryPageInterface
{
    use FrontendInteractionTrait;

    public function getRouteName(): string
    {
        return 'coreshop_checkout';
    }

    public function submitOrder(): void
    {
        // scrolled to the middle first: a flash message in the corner can cover the button
        $this->clickAndNavigate($this->getElement('submit_order'));
    }

    public function acceptTermsOfService(): void
    {
        $this->setChecked($this->getElement('terms_of_service'), true);
    }

    public function declineTermsOfService(): void
    {
        $this->setChecked($this->getElement('terms_of_service'), false);
    }

    public function submitQuote(): void
    {
        $this->clickAndNavigate($this->getElement('submit_quote'));
    }

    protected function getAdditionalParameters(): array
    {
        return [
            'stepIdentifier' => 'summary',
        ];
    }

    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'submit_order' => '[data-test-submit-order]',
            'submit_quote' => '[data-test-submit-quote]',
            'terms_of_service' => '[data-test-accept-terms]',
        ]);
    }
}
