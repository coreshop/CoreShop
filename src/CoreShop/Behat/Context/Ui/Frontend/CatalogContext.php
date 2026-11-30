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

namespace CoreShop\Behat\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Frontend\CategoryNavigationElementInterface;
use CoreShop\Behat\Element\Frontend\ProductListingElementInterface;
use CoreShop\Bundle\TestBundle\Context\ObjectIdPlaceholderTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Component\Core\Model\CategoryInterface;
use Webmozart\Assert\Assert;

/**
 * The catalog of the storefront: category pages, product listings (category, search, latest
 * products of the homepage), the category navigation and breadcrumbs.
 *
 * Names and values are captured with their quotes (see {@see StepArgumentTrait}); lists are
 * comma separated.
 */
final class CatalogContext implements Context
{
    use StepArgumentTrait;
    use ObjectIdPlaceholderTrait;

    public function __construct(
        private StorefrontPageInterface $storefrontPage,
        private ProductListingElementInterface $listing,
        private CategoryNavigationElementInterface $navigation,
    ) {
    }

    /**
     * Opens the page of a category by its URL slug, optionally with a query string
     * (`type=grid&sort=name_desc`, `{category:Boots}` is the id of that category).
     */
    #[When('/^I open the (category "[^"]+") in the storefront(?: with ("[^"]*"))?$/')]
    public function iOpenTheCategory(CategoryInterface $category, ?string $query = null): void
    {
        $query = $this->replaceObjectIdPlaceholders($this->unquote((string) $query));
        $path = (string) $category->getClass()->getLinkGenerator()?->generate($category, ['_locale' => 'en']);

        $this->storefrontPage->openPath($path . ('' !== $query ? '?' . $query : ''));
    }

    /**
     * The products of the listing in the order shown.
     */
    #[Then('/^the listing should show the products ("[^"]+")$/')]
    public function theListingShouldShowTheProducts(string $products): void
    {
        $this->assertList($this->unquote($products), $this->listing->getProductNames(), 'products of the listing');
    }

    #[Then('/^the listing should show the products ("[^"]+") in any order$/')]
    public function theListingShouldShowTheProductsInAnyOrder(string $products): void
    {
        $expected = $this->split($this->unquote($products));
        $actual = $this->listing->getProductNames();
        sort($expected);
        sort($actual);

        $this->assertList(implode(', ', $expected), $actual, 'products of the listing');
    }

    #[Then('/^the listing should show no products$/')]
    public function theListingShouldShowNoProducts(): void
    {
        $this->assertList('', $this->listing->getProductNames(), 'products of the listing');
    }

    #[Then('/^the product tile ("[^"]+") should show the price ("[^"]+")$/')]
    public function theProductTileShouldShowThePrice(string $product, string $price): void
    {
        $prices = $this->listing->getTilePrices($this->unquote($product));

        Assert::same($prices['price'], $this->unquote($price), sprintf('The tile of %s shows the price "%%s", expected "%%s".', $product));
        Assert::same($prices['old'], [], sprintf('The tile of %s shows the struck-through prices %s.', $product, implode(', ', $prices['old'])));
    }

    /**
     * A discounted price and the struck-through price before the discount (or the retail price).
     */
    #[Then('/^the product tile ("[^"]+") should show the price ("[^"]+") instead of ("[^"]+")$/')]
    public function theProductTileShouldShowThePriceInsteadOf(string $product, string $price, string $oldPrice): void
    {
        $prices = $this->listing->getTilePrices($this->unquote($product));

        Assert::same($prices['price'], $this->unquote($price), sprintf('The tile of %s shows the price "%%s", expected "%%s".', $product));
        Assert::same($prices['old'], [$this->unquote($oldPrice)], sprintf('The tile of %s shows the struck-through prices "%s".', $product, implode(', ', $prices['old'])));
    }

    #[Then('/^the product tile ("[^"]+") should (not )?offer adding it to the cart$/')]
    public function theProductTileShouldOfferAddingToTheCart(string $product, ?string $not = null): void
    {
        Assert::same($this->listing->canAddToCart($this->unquote($product)), '' === (string) $not, sprintf('The tile of %s %s an add-to-cart button.', $product, '' === (string) $not ? 'has no' : 'has'));
    }

    #[When('/^I add the product tile ("[^"]+") to the cart$/')]
    public function iAddTheProductTileToTheCart(string $product): void
    {
        $this->listing->addToCart($this->unquote($product));
    }

    #[When('/^I add the product tile ("[^"]+") to the wishlist$/')]
    public function iAddTheProductTileToTheWishlist(string $product): void
    {
        $this->listing->addToWishlist($this->unquote($product));
    }

    #[When('/^I remove the product tile ("[^"]+") from the wishlist$/')]
    public function iRemoveTheProductTileFromTheWishlist(string $product): void
    {
        $this->listing->removeFromWishlist($this->unquote($product));
    }

    /**
     * `in the wishlist` (a heart to remove it), `not in the wishlist` (a heart to add it), `no wishlist
     * button`.
     */
    #[Then('/^the product tile ("[^"]+") should show (?:the product )?(in the wishlist|not in the wishlist|no wishlist button)$/')]
    public function theProductTileShouldShowTheWishlistState(string $product, string $state): void
    {
        $expected = match ($state) {
            'in the wishlist' => 'remove',
            'not in the wishlist' => 'add',
            default => null,
        };

        Assert::same($this->listing->getWishlistState($this->unquote($product)), $expected, sprintf('The product tile %s should show %s.', $product, $state));
    }

    #[When('/^I open the product tile ("[^"]+")$/')]
    public function iOpenTheProductTile(string $product): void
    {
        $this->listing->openProduct($this->unquote($product));
    }

    #[Then('/^the listing should be shown as a (grid|list)$/')]
    public function theListingShouldBeShownAs(string $mode): void
    {
        Assert::same($this->listing->getViewMode(), $mode);
    }

    #[When('/^I show the listing as a (grid|list)$/')]
    public function iShowTheListingAs(string $mode): void
    {
        $this->listing->switchView($mode);
    }

    #[Then('/^the listing should offer the sort orders ("[^"]+")$/')]
    public function theListingShouldOfferTheSortOrders(string $orders): void
    {
        $this->assertList($this->unquote($orders), $this->listing->getSortOptions(), 'sort orders');
    }

    #[Then('/^the listing should be sorted by ("[^"]+")$/')]
    public function theListingShouldBeSortedBy(string $order): void
    {
        Assert::same($this->listing->getSelectedSort(), $this->unquote($order));
    }

    #[When('/^I sort the listing by ("[^"]+")$/')]
    public function iSortTheListingBy(string $order): void
    {
        $this->listing->sortBy($this->unquote($order));
    }

    #[Then('/^the listing should offer ("[^"]+") products per page$/')]
    public function theListingShouldOfferProductsPerPage(string $options): void
    {
        $this->assertList($this->unquote($options), $this->listing->getPerPageOptions(), 'page sizes');
    }

    #[Then('/^the listing should show ("\d+") products per page$/')]
    public function theListingShouldShowProductsPerPage(string $perPage): void
    {
        Assert::same($this->listing->getSelectedPerPage(), $this->unquote($perPage));
    }

    #[When('/^I show ("\d+") products per page$/')]
    public function iShowProductsPerPage(string $perPage): void
    {
        $this->listing->showPerPage($this->unquote($perPage));
    }

    #[Then('/^the main menu should offer the categories ("[^"]+")$/')]
    public function theMainMenuShouldOfferTheCategories(string $categories): void
    {
        $this->assertList($this->unquote($categories), $this->navigation->getMainMenuCategories(), 'entries of the main menu');
    }

    /**
     * The dropdown of a main menu entry: the category itself, then its children.
     */
    #[Then('/^the main menu entry ("[^"]+") should offer the categories ("[^"]*")$/')]
    public function theMainMenuEntryShouldOfferTheCategories(string $category, string $categories): void
    {
        $this->assertList($this->unquote($categories), $this->navigation->getMainMenuChildren($this->unquote($category)), sprintf('entries of the dropdown %s', $category));
    }

    #[When('/^I open the category ("[^"]+") from the main menu$/')]
    public function iOpenTheCategoryFromTheMainMenu(string $category): void
    {
        $this->navigation->openFromMainMenu($this->unquote($category));
    }

    #[Then('/^the category menu should offer ("[^"]+")$/')]
    public function theCategoryMenuShouldOffer(string $categories): void
    {
        $this->assertList($this->unquote($categories), $this->navigation->getCategoryMenu(), 'entries of the category menu');
    }

    #[Then('/^the category menu should highlight ("[^"]+")$/')]
    public function theCategoryMenuShouldHighlight(string $category): void
    {
        Assert::same($this->navigation->getActiveCategoryMenuEntry(), $this->unquote($category));
    }

    #[Then('/^the category menu should highlight nothing$/')]
    public function theCategoryMenuShouldHighlightNothing(): void
    {
        Assert::null($this->navigation->getActiveCategoryMenuEntry());
    }

    #[When('/^I open the category ("[^"]+") from the category menu$/')]
    public function iOpenTheCategoryFromTheCategoryMenu(string $category): void
    {
        $this->navigation->openFromCategoryMenu($this->unquote($category));
    }

    #[Then('/^the breadcrumbs should show ("[^"]+")$/')]
    public function theBreadcrumbsShouldShow(string $breadcrumbs): void
    {
        $this->assertList($this->unquote($breadcrumbs), $this->navigation->getBreadcrumbs(), 'breadcrumbs');
    }

    #[When('/^I follow the breadcrumb ("[^"]+")$/')]
    public function iFollowTheBreadcrumb(string $name): void
    {
        $this->navigation->followBreadcrumb($this->unquote($name));
    }

    /**
     * @param list<string> $actual
     */
    private function assertList(string $expected, array $actual, string $what): void
    {
        if ($this->split($expected) !== $actual) {
            throw new \RuntimeException(sprintf('Expected the %s "%s", got "%s": %s', $what, $expected, implode(', ', $actual), $this->storefrontPage->describe()));
        }
    }

    /**
     * @return list<string>
     */
    private function split(string $list): array
    {
        return '' === trim($list) ? [] : array_values(array_map('trim', explode(',', $list)));
    }
}
