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
 * The product detail page of the storefront (`Product/detail.html.twig`): price block, tax line,
 * stock, units, quantity price ranges, images, texts, variant attributes, add to cart and wishlist.
 */
interface ProductDetailElementInterface
{
    public function getName(): ?string;

    /**
     * The main price block: `price` (formatted), `old` (struck-through prices), `discount` ("(-€10.00)"
     * or null), `taxLabel` (`incl`, `excl` or null).
     *
     * @return array{price: ?string, old: list<string>, discount: ?string, taxLabel: ?string}
     */
    public function getPrices(): array;

    /**
     * The tax line below the price ("incl. 20% Tax (€20.00)"), null when there is none.
     */
    public function getTaxLine(): ?string;

    /**
     * @return array{state: ?string, text: string} state `in-stock` / `out-of-stock`
     */
    public function getStock(): array;

    /**
     * Texts of the page: `name`, `ean`, `brand`, `short description`, `description` (null when not shown).
     *
     * @return array<string, ?string>
     */
    public function getDetails(): array;

    public function canAddToCart(): bool;

    /**
     * The hint next to a disabled add-to-cart button (a tracked product without stock), null without one.
     */
    public function getAddToCartHint(): ?string;

    /**
     * Submits the add-to-cart form without its button (`form.submit()`: no submitter, no browser
     * validation), the way a crafted request with the page's CSRF token would, and waits for the next page.
     * Works when the button is disabled.
     */
    public function submitAddToCartFormDirectly(?string $quantity = null): void;

    /**
     * `value`, `min`, `step`, `precision` (`data-cs-unit-precision`) of the quantity field.
     *
     * @return array<string, ?string>
     */
    public function getQuantityField(): array;

    /**
     * Sets the quantity (as the form submits it) and, optionally, the unit (label of the unit
     * select), then submits the add-to-cart form and waits for the next page. Without the browser's
     * validation the form is submitted as a crafted request would be (`novalidate`).
     */
    public function addToCart(?string $quantity = null, ?string $unit = null, bool $browserValidation = true): void;

    /**
     * Sets the quantity and presses the add-to-cart button; returns the browser's validation message
     * when the browser refuses to submit, null when the form was submitted.
     */
    public function tryToAddToCart(string $quantity): ?string;

    /**
     * Clicks the + (`$times` > 0) or - (`$times` < 0) button of the quantity spinner.
     */
    public function useQuantitySpinner(int $times): void;

    /**
     * @return list<string> labels of the unit select
     */
    public function getUnitOptions(): array;

    public function chooseUnit(string $unit): void;

    /**
     * The label of the default unit price ("Price per Pieces:") and the additional units.
     *
     * @return array{default: ?string, units: list<array{unit: string, price: string, conversion: string}>}
     */
    public function getUnitPrices(): array;

    /**
     * Rows of the quantity price ranges table, in the order shown.
     *
     * @return list<array{unit: string, from: string, price: string, priceExcl: string, note: string, bestOffer: string}>
     */
    public function getQuantityPriceRanges(): array;

    public function hasQuantityPriceRanges(): bool;

    /**
     * File names of the images of the gallery (`main`) and of the thumbnails (`thumbnails`), and
     * whether every image has been loaded by the browser (`loaded`).
     *
     * @return array{main: list<string>, thumbnails: list<string>, loaded: bool}
     */
    public function getImages(): array;

    /**
     * The image the gallery shows (file name of the active slide).
     */
    public function getShownImage(): ?string;

    /**
     * Clicks a thumbnail and waits until the gallery shows its image.
     */
    public function chooseThumbnail(string $image): void;

    public function canAddToWishlist(): bool;

    public function isInWishlist(): bool;

    public function addToWishlist(): void;

    public function removeFromWishlist(): void;

    /**
     * The attribute groups of a variant product: group name => list of `[name, state]`, state
     * `selected`, `enabled` or `disabled`.
     *
     * @return array<string, list<array{name: string, state: string}>>
     */
    public function getAttributeGroups(): array;

    /**
     * Chooses an attribute; `$opensVariant` when this completes the selection and the page
     * redirects to the variant.
     */
    public function chooseAttribute(string $group, string $attribute, bool $opensVariant): void;
}
