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
 * A product listing of the storefront: the product tiles of a category (list and grid view),
 * of the search results and of the latest products on the homepage, and the controls of a
 * category listing (list/grid toggle, sort order, products per page).
 *
 * Tiles are addressed by the product name (`data-test-product-tile`).
 */
interface ProductListingElementInterface
{
    /**
     * @return list<string> the product names in the order of the tiles
     */
    public function getProductNames(): array;

    /**
     * @return array{price: ?string, old: list<string>} the price of the tile and the struck-through
     *                                                  prices (the price before discounts, the retail price)
     */
    public function getTilePrices(string $product): array;

    public function canAddToCart(string $product): bool;

    /**
     * Submits the add-to-cart form of the tile (quantity 1).
     */
    public function addToCart(string $product): void;

    /**
     * Follows the name link of the tile to the product page.
     */
    public function openProduct(string $product): void;

    /**
     * `grid` or `list` (the active view toggle), null when the page has no toggle.
     */
    public function getViewMode(): ?string;

    public function switchView(string $mode): void;

    /**
     * @return list<string> labels of the sort orders offered
     */
    public function getSortOptions(): array;

    public function getSelectedSort(): string;

    public function sortBy(string $label): void;

    /**
     * @return list<string>
     */
    public function getPerPageOptions(): array;

    public function getSelectedPerPage(): string;

    public function showPerPage(string $perPage): void;

    /**
     * Whether the tile offers the wishlist: `add` (heart to add), `remove` (in the wishlist, heart to
     * remove) or null (no wishlist button).
     */
    public function getWishlistState(string $product): ?string;

    public function addToWishlist(string $product): void;

    public function removeFromWishlist(string $product): void;
}
