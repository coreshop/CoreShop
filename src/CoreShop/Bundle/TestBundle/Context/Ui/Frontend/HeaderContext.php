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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Frontend\HeaderElementInterface;
use Webmozart\Assert\Assert;

/**
 * The header of the storefront: mini cart, currency and language switchers, the account menu,
 * search and the links.
 */
final class HeaderContext implements Context
{
    use StepArgumentTrait;

    public function __construct(
        private HeaderElementInterface $header,
    ) {
    }

    #[Then('/^the mini cart should show (\d+) items?$/')]
    public function theMiniCartShouldShowItems(string $count): void
    {
        Assert::same($this->header->getMiniCartCount(), (int) $count);
    }

    #[Then('/^the mini cart should show the total ("[^"]+")$/')]
    public function theMiniCartShouldShowTheTotal(string $total): void
    {
        Assert::same($this->header->getMiniCartTotal(), $this->unquote($total));
    }

    /**
     * Columns: `name`, `quantity` (as shown: `x2`), `total`.
     */
    #[Then('/^the mini cart should list:$/')]
    public function theMiniCartShouldList(TableNode $table): void
    {
        $actual = $this->header->getMiniCartItems();

        Assert::count($actual, count($table->getColumnsHash()), self::message('The mini cart lists %s.', json_encode($actual, \JSON_UNESCAPED_UNICODE)));

        foreach ($table->getColumnsHash() as $index => $row) {
            foreach ($row as $column => $value) {
                Assert::same($actual[$index][$column] ?? null, $value, self::message('Item %d of the mini cart: %s', $index + 1, json_encode($actual, \JSON_UNESCAPED_UNICODE)));
            }
        }
    }

    #[Then('/^the mini cart should show the subtotal ("[^"]+") and the total ("[^"]+")$/')]
    public function theMiniCartShouldShowTheSubtotalAndTotal(string $subtotal, string $total): void
    {
        Assert::same($this->header->getMiniCartTotals(), ['subtotal' => $this->unquote($subtotal), 'total' => $this->unquote($total)]);
    }

    #[When('/^I remove ("[^"]+") from the mini cart$/')]
    public function iRemoveFromTheMiniCart(string $productName): void
    {
        $this->header->removeFromMiniCart($this->unquote($productName));
    }

    #[When('/^I go to the cart from the mini cart$/')]
    public function iGoToTheCartFromTheMiniCart(): void
    {
        $this->header->followMiniCartLink('cart');
    }

    #[When('/^I go to the checkout from the mini cart$/')]
    public function iGoToTheCheckoutFromTheMiniCart(): void
    {
        $this->header->followMiniCartLink('checkout');
    }

    #[Then('/^the storefront currency should be ("[A-Z]{3}")$/')]
    public function theStorefrontCurrencyShouldBe(string $isoCode): void
    {
        Assert::same($this->header->getCurrentCurrency(), $this->unquote($isoCode));
    }

    /**
     * The currencies of the switcher in the header, "" for none (a store with one currency offers no switch).
     */
    #[Then('/^the storefront should offer the currencies ("[^"]*")$/')]
    public function theStorefrontShouldOfferTheCurrencies(string $isoCodes): void
    {
        Assert::same(implode(', ', $this->header->getCurrencies()), $this->unquote($isoCodes));
    }

    #[When('/^I switch the storefront currency to ("[A-Z]{3}")$/')]
    public function iSwitchTheStorefrontCurrencyTo(string $isoCode): void
    {
        $this->header->switchCurrency($this->unquote($isoCode));
    }

    #[Then('/^the storefront language should be ("[^"]+")$/')]
    public function theStorefrontLanguageShouldBe(string $locale): void
    {
        Assert::same($this->header->getCurrentLocale(), $this->unquote($locale));
    }

    #[Then('/^the storefront should offer the languages ("[^"]*")$/')]
    public function theStorefrontShouldOfferTheLanguages(string $locales): void
    {
        Assert::same(implode(', ', $this->header->getLocales()), $this->unquote($locales));
    }

    #[When('/^I switch the storefront language to ("[^"]+")$/')]
    public function iSwitchTheStorefrontLanguageTo(string $locale): void
    {
        $this->header->switchLocale($this->unquote($locale));
    }

    #[Then('/^I should be logged in to the storefront$/')]
    public function iShouldBeLoggedInToTheStorefront(): void
    {
        Assert::true($this->header->isLoggedIn(), 'The header shows no account menu.');
    }

    #[Then('/^I should not be logged in to the storefront$/')]
    public function iShouldNotBeLoggedInToTheStorefront(): void
    {
        Assert::false($this->header->isLoggedIn(), 'The header shows the account menu.');
    }

    #[Then('/^the account menu should greet ("[^"]+")$/')]
    public function theAccountMenuShouldGreet(string $greeting): void
    {
        Assert::same($this->header->getAccountGreeting(), $this->unquote($greeting));
    }

    #[Then('/^the account menu should offer ("[^"]+")$/')]
    public function theAccountMenuShouldOffer(string $entries): void
    {
        Assert::same(implode(', ', $this->header->getAccountMenuEntries()), $this->unquote($entries));
    }

    #[When('/^I open ("[^"]+") in the account menu$/')]
    public function iOpenInTheAccountMenu(string $entry): void
    {
        $this->header->openAccountMenuEntry($this->unquote($entry));
    }

    #[When('/^I log out of the storefront$/')]
    public function iLogOutOfTheStorefront(): void
    {
        $this->header->logOut();
    }

    #[When('/^I search the storefront for ("[^"]+")$/')]
    public function iSearchTheStorefrontFor(string $term): void
    {
        $this->header->search($this->unquote($term));
    }

    /**
     * Links: `home`, `wishlist`, `cart list`, `cart`, `checkout`, `account`, `login`, `register`.
     */
    #[When('/^I follow the ("[^"]+") link of the header$/')]
    public function iFollowTheLinkOfTheHeader(string $link): void
    {
        $this->header->followLink($this->unquote($link));
    }

    #[Then('/^the header should (not )?offer the ("[^"]+") link$/')]
    public function theHeaderShouldOfferTheLink(?string $not, string $link): void
    {
        Assert::same($this->header->hasLink($this->unquote($link)), '' === (string) $not, self::message('The header %s the %s link.', '' === (string) $not ? 'does not offer' : 'offers', $link));
    }

    /**
     * A failure message for Webmozart's assertions, which run the message through sprintf()
     * again: percent signs of the values (prices, "20% VAT") must not be read as placeholders.
     */
    private static function message(string $format, mixed ...$arguments): string
    {
        return str_replace('%', '%%', sprintf($format, ...$arguments));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(HeaderContext::class, 'CoreShop\Behat\Context\Ui\Frontend\HeaderContext');
