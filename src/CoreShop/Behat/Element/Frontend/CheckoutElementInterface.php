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
 * The checkout steps of the storefront and the pages after it (thank-you, revise): progress bar, address,
 * shipping, payment and summary step, totals, items and addresses of an order on the page.
 */
interface CheckoutElementInterface
{
    /**
     * @return array<string, string> step identifier => `current`, `done` or `open`
     */
    public function getProgress(): array;

    /**
     * The identifier of the step the page shows (`data-test-checkout-step-content`), null outside of the checkout.
     */
    public function getCurrentStep(): ?string;

    /**
     * The error of a step that could not be committed, null without one.
     */
    public function getStepError(): ?string;

    public function openStepThroughProgressBar(string $step): void;

    public function chooseInvoiceAddress(string $text): void;

    public function chooseShippingAddress(string $text): void;

    public function useInvoiceAsShippingAddress(bool $use): void;

    public function isShippingAddressShown(): bool;

    public function canAddShippingAddress(): bool;

    /**
     * Follows the link of the address step that adds a new address and comes back.
     *
     * @param 'invoice'|'shipping' $kind
     */
    public function followAddAddressLink(string $kind): void;

    /**
     * Lines of the address card of the address step (filled by JavaScript), the summary step or an order page.
     *
     * @param 'invoice'|'shipping' $kind
     *
     * @return list<string>
     */
    public function getAddress(string $kind): array;

    /**
     * @return list<array{carrier: string, price: string, description: string}>
     */
    public function getCarriers(): array;

    public function chooseCarrier(string $carrier): void;

    public function getChosenCarrier(): ?string;

    public function showsNoCarrier(): bool;

    /**
     * @return list<string> titles of the payment providers offered
     */
    public function getPaymentProviders(): array;

    public function choosePaymentProvider(string $title): void;

    /**
     * @return list<string> names of the payment settings fields shown for the chosen provider (`outcome`)
     */
    public function getPaymentSettingsFields(): array;

    /**
     * @return array<string, string>
     */
    public function getTotals(): array;

    /**
     * @return list<array{name: string, gift: string, removable: string, unitPrice: string, total: string}>
     */
    public function getItems(): array;

    /**
     * @return list<array{rule: string, discount: string}> the cart price rules of the totals block
     */
    public function getPriceRules(): array;

    public function removeItem(string $name): void;

    /**
     * The order number of the order the page shows (thank-you, revise, order detail).
     */
    public function getOrderNumber(): ?string;
}
