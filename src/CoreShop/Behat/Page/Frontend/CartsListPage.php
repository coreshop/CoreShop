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

namespace CoreShop\Behat\Page\Frontend;

use CoreShop\Bundle\TestBundle\Page\Frontend\AbstractFrontendPage;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use CoreShop\Bundle\TestBundle\Service\DriverHelper;

class CartsListPage extends AbstractFrontendPage implements CartsListPageInterface
{
    use FrontendInteractionTrait;

    public function getNamedCarts(): array
    {
        $carts = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('named-cart')) as $card) {
            $radio = $card->find('css', $this->testAttribute('cart'));
            $total = $card->find('css', $this->testAttribute('total'));

            $carts[] = [
                'name' => (string) $card->getAttribute('data-test-named-cart'),
                'total' => null !== $total ? trim(str_replace("\u{a0}", ' ', $this->textOf($total))) : '',
                'selected' => null !== $radio && $radio->isChecked() ? 'yes' : 'no',
            ];
        }

        return $carts;
    }

    public function deleteNamedCart(string $name): void
    {
        $radio = $this->waitForElement($this->testAttribute('cart', $name));
        $this->setChecked($radio, true);
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('cart-delete-button')));
    }

    public function getRouteName(): string
    {
        return 'coreshop_cart_list';
    }

    public function namedCartIsSelected(string $name = 'default'): bool
    {
        return $this->getElement('cart', ['%name%' => $name])->isSelected();
    }

    public function getNamedCartTotal(string $name = 'default'): string
    {
        return $this->getElement('named-cart-total', ['%name%' => $name])->getText();
    }

    public function selectNamedCart(string $name = 'default'): void
    {
        $value = $this->getElement('cart', ['%name%' => $name])->getAttribute('value');

        $this->getElement('cart_select')->selectOption($value);
        DriverHelper::waitForNavigation($this->getSession(), fn () => $this->getElement('cart_select_button')->click());
    }

    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'cart' => '[data-test-cart="%name%"]',
            'named-cart-total' => '[data-test-named-cart="%name%"] [data-test-total]',
            'cart_select' => '[name="coreshop[list]"]',
            'cart_select_button' => '[data-test-cart-select-button]',
            'cart_delete_button' => '[data-test-cart-delete-button]',
        ]);
    }
}
