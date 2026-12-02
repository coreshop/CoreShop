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

/**
 * The pages of the customer account the forms do not cover: the address book (`Customer/addresses`), the order
 * history (`Customer/orders`) and the quote button of the cart. Forms (address, settings,
 * password) are filled through {@see \CoreShop\Bundle\TestBundle\Element\Frontend\FrontendFormElementInterface}.
 */
interface AccountElementInterface
{
    /**
     * @return list<array{street: string, number: string, postcode: string, city: string, country: string}>
     */
    public function getAddressBook(): array;

    public function editAddress(string $street): void;

    public function deleteAddress(string $street): void;

    public function addAddress(): void;

    /**
     * @return list<array{number: string, date: string, total: string, state: string}>
     */
    public function getOrderHistory(): array;

    public function openOrder(string $number): void;

    public function canRequestQuote(): bool;

    public function requestQuote(): void;
}
