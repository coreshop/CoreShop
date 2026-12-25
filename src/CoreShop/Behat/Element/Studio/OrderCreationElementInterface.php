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

namespace CoreShop\Behat\Element\Studio;

use Behat\Mink\Element\NodeElement;

/**
 * The panel that creates an order or a cart for a customer (`OrderCreationPanel`): base
 * settings, products, addresses, shipping, payment and the totals of the preview. The fields of
 * the steps are schema forms and are set with {@see FormElementInterface}, scoped to
 * {@see getPanel()}. Products are addressed by their name.
 */
interface OrderCreationElementInterface
{
    /**
     * Waits until the panel is shown with its customer loaded and returns it.
     */
    public function getPanel(): NodeElement;

    /**
     * @return array{name: string, email: string}
     */
    public function getCustomer(): array;

    /**
     * Adds products by their full path through the element selector of Studio.
     *
     * @param list<string> $paths
     */
    public function addProducts(array $paths): void;

    public function setQuantity(string $product, int $quantity): void;

    /**
     * Types the decimal amount ("15", "15.5") into the custom price of the product.
     */
    public function setCustomPrice(string $product, string $price): void;

    /**
     * Types the percentage ("10") into the discount of the product.
     */
    public function setCustomDiscount(string $product, string $percentage): void;

    public function removeProduct(string $product): void;

    /**
     * The products of the new sale as column => value (`productName`, `quantity`, `price`,
     * `total`), once the preview has been calculated.
     *
     * @return list<array<string, string>>
     */
    public function getItems(): array;

    /**
     * The totals of the preview: key (`subtotal`, `shipping`, `total_tax`, `total`, ...) => amount.
     *
     * @return array<string, string>
     */
    public function getSummary(): array;

    /**
     * The price the shipping step shows for the chosen carrier.
     */
    public function getShippingPrice(): string;

    /**
     * Whether a step (`address`, `shipping`, `payment`, ...) can be used yet.
     */
    public function isStepEnabled(string $step): bool;

    /**
     * Whether the sale can be created (the "Create Order"/"Create Cart" buttons are enabled).
     */
    public function canCreate(): bool;

    /**
     * Waits until no preview request is running any more.
     */
    public function waitForPreview(): void;

    public function createOrder(): void;

    public function createCart(string $name): void;

    /**
     * @return array{type: string, id: int}
     */
    public function getCreatedSale(): array;

    /**
     * Opens the sale that has just been created from the success dialog.
     */
    public function openCreatedSale(): void;

    /**
     * Error alerts of the panel (failed preview or creation).
     *
     * @return list<string>
     */
    public function getErrors(): array;
}
