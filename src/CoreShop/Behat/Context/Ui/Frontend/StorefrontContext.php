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

use Behat\Step\Given;
use CoreShop\Behat\Context\Domain\StorefrontDataContext;
use CoreShop\Behat\Page\Frontend\ProductPageInterface;
use CoreShop\Behat\Service\Tracking\TrackerSwitch;
use CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontContext as BaseStorefrontContext;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Frontend\FlashMessagesElementInterface;
use CoreShop\Bundle\TestBundle\Element\Frontend\PaginationElementInterface;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Bundle\TestBundle\Service\SecurityServiceInterface;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\User\Repository\UserRepositoryInterface;
use Pimcore\Model\DataObject\Concrete;
use Webmozart\Assert\Assert;

/**
 * The generic storefront steps of the testing kit ({@see BaseStorefrontContext}: routes, pages,
 * requests, browser sessions, flash messages, pagination) plus CoreShop's: browsing as a customer,
 * starting a visit with a cart or wishlist, and the placeholders of carts, wishlists and their
 * items in route parameters and form data ({@see StorefrontDataContext::replaceStorefrontPlaceholders()}).
 */
final class StorefrontContext extends BaseStorefrontContext
{
    use StepArgumentTrait;

    public function __construct(
        SharedStorageInterface $sharedStorage,
        StorefrontPageInterface $storefrontPage,
        private ProductPageInterface $productPage,
        FlashMessagesElementInterface $flashMessages,
        PaginationElementInterface $pagination,
        private SecurityServiceInterface $securityService,
        private UserRepositoryInterface $userRepository,
        private StorefrontDataContext $storefrontData,
    ) {
        parent::__construct($sharedStorage, $storefrontPage, $flashMessages, $pagination);
    }

    /**
     * The e-commerce trackers of the following storefront requests (comma separated types of the tracker registry,
     * e.g. "google-analytics-4"), all others are off: the test web server reads the cookie (TrackerSwitch).
     */
    #[Given('/^the storefront uses the trackers? ("[^"]+")$/')]
    public function theStorefrontUsesTheTracker(string $trackers): void
    {
        $this->storefrontPage->setCookie(TrackerSwitch::COOKIE, (string) preg_replace('/\s*,\s*/', ',', $this->unquote($trackers)));
    }

    /**
     * `"visitor"` does nothing, an email logs in as that user (like `I am logged in as`).
     */
    #[Given('/^I browse the storefront as ("[^"]+")$/')]
    public function iBrowseTheStorefrontAs(string $who): void
    {
        $who = $this->unquote($who);

        if ('visitor' === $who) {
            return;
        }

        $user = $this->userRepository->findByLoginIdentifier($who);
        Assert::notNull($user, sprintf('There is no user "%s" to browse the storefront as.', $who));

        $this->securityService->logIn($user);
    }

    /**
     * Prepares the cart or the wishlist of the browser session through the storefront:
     * `"an empty cart"`, `"the product in my cart"`, `"the product in my wishlist"` (the product
     * of the scenario, `product` of the shared storage). The wishlist is stored as `wishlist`.
     */
    #[Given('/^I start my visit with ("[^"]+")$/')]
    public function iStartMyVisitWith(string $start): void
    {
        $start = $this->unquote($start);

        if ('an empty cart' === $start) {
            return;
        }

        $product = $this->sharedStorage->get('product');
        Assert::isInstanceOf($product, Concrete::class);
        $this->productPage->tryToOpenWithUri($product->getClass()->getLinkGenerator()->generate($product, ['_locale' => 'en']));

        match ($start) {
            'the product in my cart' => $this->productPage->addToCart(),
            'the product in my wishlist' => $this->productPage->addToWishlist(),
            default => throw new \InvalidArgumentException(sprintf('Unknown start "%s" ("an empty cart", "the product in my cart", "the product in my wishlist").', $start)),
        };

        if ('the product in my wishlist' === $start) {
            $this->sharedStorage->set('wishlist', $this->storefrontData->getLatestWishlist());
        }
    }

    protected function replacePlaceholders(string $value): string
    {
        return $this->storefrontData->replaceStorefrontPlaceholders($value);
    }
}
