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

namespace CoreShop\Behat\Element\Frontend;

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class AccountElement extends Element implements AccountElementInterface
{
    use FrontendInteractionTrait;

    public function getAddressBook(): array
    {
        $this->waitForElement($this->testAttribute('page-content', 'customer-addresses'));

        return array_values(array_map(
            fn (NodeElement $row): array => [
                'street' => $this->cell($row, 'address-street'),
                'number' => $this->cell($row, 'address-number'),
                'postcode' => $this->cell($row, 'address-postcode'),
                'city' => $this->cell($row, 'address-city'),
                'country' => $this->cell($row, 'address-country'),
            ],
            $this->getDocument()->findAll('css', $this->testAttribute('address-row')),
        ));
    }

    public function editAddress(string $street): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('addresses-link', $street)));
    }

    public function deleteAddress(string $street): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('address-delete', $street)));
    }

    public function addAddress(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('address-add')));
    }

    public function getOrderHistory(): array
    {
        $this->waitForElement($this->testAttribute('page-content', 'customer-orders'));

        return array_values(array_map(
            fn (NodeElement $row): array => [
                'number' => (string) $row->getAttribute('data-test-order-row'),
                'date' => $this->cell($row, 'order-date'),
                'total' => $this->cell($row, 'order-total'),
                'state' => $this->cell($row, 'order-state'),
            ],
            $this->getDocument()->findAll('css', $this->testAttribute('order-row')),
        ));
    }

    public function openOrder(string $number): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('order-detail-link', $number)));
    }

    public function canRequestQuote(): bool
    {
        return null !== $this->findVisible($this->testAttribute('cart-create-quote-button'));
    }

    public function requestQuote(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('cart-create-quote-button')));
    }

    private function cell(NodeElement $row, string $attribute): string
    {
        $cell = $row->find('css', $this->testAttribute($attribute));

        return null === $cell ? '' : trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{a0}", ' ', $this->textOf($cell))));
    }
}
