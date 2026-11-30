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
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Page\Frontend\ProductPageInterface;
use CoreShop\Behat\Page\Frontend\WishlistPageInterface;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use Pimcore\Model\DataObject\Concrete;
use Webmozart\Assert\Assert;

final class WishlistContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private WishlistPageInterface $wishlistPage,
        private ProductPageInterface $productPage,
    ) {
    }

    #[When('I see the summary of my wishlist')]
    public function iOpenWishlistSummaryPage(): void
    {
        $this->wishlistPage->open();
    }

    #[Then('my wishlist should be empty')]
    #[Then('wishlist should be empty with no value')]
    public function iShouldBeNotifiedThatMyWishlistIsEmpty(): void
    {
        $this->wishlistPage->open();

        Assert::true($this->wishlistPage->isEmpty());
    }

    #[Given('/^I add this (product) to the wishlist$/')]
    #[Given('/^I add (product "[^"]+") to the wishlist$/')]
    public function iAddProductToTheWishlist(ProductInterface $product): void
    {
        $path = null;

        if ($product instanceof Concrete) {
            $path = $product->getClass()->getLinkGenerator()->generate($product, ['_locale' => 'en']);
        }

        $this->productPage->tryToOpenWithUri($path);
        $this->productPage->addToWishlist();

        $this->sharedStorage->set('product', $product);
    }

    #[Given('I removed product :productName from the wishlist')]
    #[When('I remove product :productName from the wishlist')]
    public function iRemoveProductFromTheWishlist(string $productName): void
    {
        $this->wishlistPage->open();
        $this->wishlistPage->removeProduct($productName);
    }

    #[Then('/^I should be(?: on| redirected to) the wishlist summary page$/')]
    public function shouldBeOnMyCartSummaryPage(): void
    {
        $this->wishlistPage->verify();
    }

    #[Then('this wishlist item should have name :itemName')]
    public function thisProductShouldHaveName($itemName): void
    {
        Assert::true($this->wishlistPage->hasItemNamed($itemName));
    }

    #[Then('I can see the share wishlist link')]
    public function iCanSeeTheShareWishlistLink(): void
    {
        Assert::true($this->wishlistPage->hasShareWishlistLink());
    }

    #[Given('I visit the share wishlist link')]
    public function iVisitTheShareWishlistLink(): void
    {
        $this->wishlistPage->open();
        $this->wishlistPage->tryToOpenWithUri($this->wishlistPage->getShareWishlistLink());
    }

    /**
     * The products of the wishlist page the browser shows (the visitor's own list is opened when the
     * browser shows no wishlist), in any order; `""` for none.
     */
    #[Then('/^the wishlist should show the products ("[^"]*")$/')]
    public function theWishlistShouldShowTheProducts(string $products): void
    {
        $this->wishlistPage->openUnlessShown();

        $expected = array_values(array_filter(array_map('trim', explode(',', trim($products, '"'))), static fn (string $name): bool => '' !== $name));
        $actual = $this->wishlistPage->getProductNames();
        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The wishlist shows the products "%s".', implode(', ', $actual)));
    }

    /**
     * A shared list: no remove buttons and no share link of its own.
     */
    #[Then('/^the wishlist should be shown read-only$/')]
    public function theWishlistShouldBeShownReadOnly(): void
    {
        $this->wishlistPage->openUnlessShown();

        Assert::isEmpty($this->wishlistPage->getRemovableProductNames(), sprintf('The wishlist offers to remove "%s".', implode(', ', $this->wishlistPage->getRemovableProductNames())));
        Assert::false($this->wishlistPage->showsShareLink(), 'The wishlist shows a share link.');
    }

    /**
     * Opens the visitor's wishlist and keeps the link it offers for sharing (shared storage
     * `wishlist_share_link`).
     */
    #[Given('/^I (?:remember|remembered) the share link of my wishlist$/')]
    public function iRememberTheShareLinkOfMyWishlist(): void
    {
        $this->wishlistPage->open();
        $this->sharedStorage->set('wishlist_share_link', $this->wishlistPage->getShareWishlistLink());
    }

    #[When('/^I open the remembered share link of the wishlist$/')]
    public function iOpenTheRememberedShareLink(): void
    {
        $this->wishlistPage->tryToOpenWithUri((string) $this->sharedStorage->get('wishlist_share_link'));
    }
}
