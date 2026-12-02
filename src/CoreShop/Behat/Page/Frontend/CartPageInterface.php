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

use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendPageInterface;
use CoreShop\Component\Product\Model\ProductUnitDefinitionInterface;

interface CartPageInterface extends FrontendPageInterface
{
    public function isEmpty(): bool;

    public function isSingleItemOnPage(): bool;

    public function hasItemNamed(string $name): bool;

    public function hasProductInUnit(string $name, ProductUnitDefinitionInterface $unitDefinition): bool;

    public function getItemUnitPriceWithUnit(string $name, ProductUnitDefinitionInterface $unitDefinition): string;

    public function getItemUnitPrice(string $productName): string;

    public function getItemTotalPrice(string $productName): string;

    public function getItemTotalPriceWithUnit(string $name, ProductUnitDefinitionInterface $unitDefinition): string;

    public function getQuantity(string $productName): int;

    /**
     * Without the browser's validation the value is set as is and the form is submitted with
     * `novalidate`, like a crafted request.
     */
    public function changeQuantity(string $productName, string $quantity, bool $browserValidation = true): void;

    /**
     * `step` and `precision` (`data-cs-unit-precision`) of the quantity field of an item.
     *
     * @return array{step: ?string, precision: ?string}
     */
    public function getQuantityFieldSettings(string $productName): array;

    public function removeProduct(string $productName): void;

    public function applyVoucherCode(string $voucherCode): void;

    public function getTotal(): string;

    /**
     * Lines of the totals block: `subtotal`, `subtotal-excl`, `discount`, `discount-excl`, `shipping`,
     * `shipping-excl`, `tax <tax name>`, `payment-fee`, `total-tax`, `total`, `comment` => amount (text
     * without the label), in the order shown.
     *
     * @return array<string, string>
     */
    public function getSummaryLines(): array;

    /**
     * Cart price rules applied to the cart, in the order shown.
     *
     * @return list<array{rule: string, discount: string, removable: string}>
     */
    public function getPriceRules(): array;

    public function removeVoucher(string $voucherCode): void;

    /**
     * Types the code and presses Enter in the voucher field (implicit submission of the cart form).
     */
    public function applyVoucherCodeWithEnter(string $voucherCode): void;

    /**
     * Names of the items in the order shown, with what the customer can do with them.
     *
     * @return list<array{name: string, gift: string, removable: string, quantity: string, unitPrice: string, total: string}>
     */
    public function getItems(): array;

    public function hasShippingCalculator(): bool;

    /**
     * Fills in country (label) and postcode of the shipping estimate and waits for its answer
     * (shop.js posts it and replaces the box).
     */
    public function estimateShipping(string $country, string $postcode): void;

    /**
     * @return array<string, string>|null carrier name => price; null when no carrier was found
     */
    public function getEstimatedCarriers(): ?array;

    /**
     * Opens the cart unless the browser shows it already (keeps its flash messages).
     */
    public function openUnlessShown(): void;
}
