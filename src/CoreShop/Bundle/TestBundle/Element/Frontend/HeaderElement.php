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

namespace CoreShop\Bundle\TestBundle\Element\Frontend;

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class HeaderElement extends Element implements HeaderElementInterface
{
    use FrontendInteractionTrait;

    public function getMiniCartCount(): int
    {
        return (int) $this->textOf($this->header()->find('css', $this->testAttribute('mini-cart-count')) ?? $this->missing('mini-cart-count'));
    }

    public function getMiniCartTotal(): string
    {
        return $this->textOf($this->miniCart()->find('css', $this->testAttribute('mini-cart-toggle') . ' ' . $this->testAttribute('cart-total')) ?? $this->missing('cart-total'));
    }

    public function getMiniCartItems(): array
    {
        $items = [];

        foreach ($this->miniCart()->findAll('css', $this->testAttribute('mini-cart-item')) as $item) {
            $quantity = $item->find('css', $this->testAttribute('mini-cart-item-quantity'));
            $total = $item->find('css', $this->testAttribute('mini-cart-item-total'));

            $items[] = [
                'name' => (string) $item->getAttribute('data-test-mini-cart-item'),
                'quantity' => null !== $quantity ? $this->textOf($quantity) : '',
                'total' => null !== $total ? $this->textOf($total) : '',
            ];
        }

        return $items;
    }

    public function getMiniCartTotals(): ?array
    {
        $subtotal = $this->miniCart()->find('css', $this->testAttribute('mini-cart-subtotal'));
        $total = $this->miniCart()->find('css', $this->testAttribute('mini-cart-total'));

        if (null === $subtotal || null === $total) {
            return null;
        }

        return ['subtotal' => $this->textOf($subtotal), 'total' => $this->textOf($total)];
    }

    public function removeFromMiniCart(string $productName): void
    {
        $this->openMiniCart();

        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('mini-cart-item-remove', $productName), $this->miniCart()));
    }

    public function followMiniCartLink(string $link): void
    {
        $testAttribute = match (strtolower($link)) {
            'cart' => 'mini-cart-cart-link',
            'checkout' => 'mini-cart-checkout-link',
            default => throw new \InvalidArgumentException(sprintf('The mini cart has no link "%s" (cart, checkout).', $link)),
        };

        $this->openMiniCart();

        $this->clickAndNavigate($this->waitForVisible($this->testAttribute($testAttribute), $this->miniCart()));
    }

    public function getCurrentCurrency(): string
    {
        return (string) ($this->header()->find('css', $this->testAttribute('currency-current')) ?? $this->missing('currency-current'))->getAttribute('data-test-currency-current');
    }

    public function getCurrencies(): array
    {
        return array_values(array_map(
            static fn (NodeElement $element): string => (string) $element->getAttribute('data-test-currency-selector-code'),
            $this->header()->findAll('css', $this->testAttribute('currency-selector-code')),
        ));
    }

    public function switchCurrency(string $isoCode): void
    {
        $menu = $this->openDropdown($this->waitForVisible($this->testAttribute('currency-selector'), $this->header()));

        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('currency-selector-code', $isoCode), $menu));
    }

    public function getCurrentLocale(): string
    {
        return (string) ($this->header()->find('css', $this->testAttribute('locale-current')) ?? $this->missing('locale-current'))->getAttribute('data-test-locale-current');
    }

    public function getLocales(): array
    {
        return array_values(array_map(
            static fn (NodeElement $element): string => (string) $element->getAttribute('data-test-locale-selector-code'),
            $this->header()->findAll('css', $this->testAttribute('locale-selector-code')),
        ));
    }

    public function switchLocale(string $locale): void
    {
        $menu = $this->openDropdown($this->waitForVisible($this->testAttribute('locale-selector'), $this->header()));

        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('locale-selector-code', $locale), $menu));
    }

    public function isLoggedIn(): bool
    {
        return null !== $this->header()->find('css', $this->testAttribute('account-menu'));
    }

    public function getAccountGreeting(): string
    {
        return $this->textOf($this->header()->find('css', $this->testAttribute('account-menu-greeting')) ?? $this->missing('account-menu-greeting'));
    }

    public function getAccountMenuEntries(): array
    {
        return array_values(array_map(
            fn (NodeElement $element): string => $this->textOf($element),
            $this->header()->findAll('css', $this->testAttribute('account-menu-link')),
        ));
    }

    public function openAccountMenuEntry(string $label): void
    {
        $menu = $this->openDropdown($this->waitForVisible($this->testAttribute('account-menu-toggle'), $this->header()));

        foreach ($menu->findAll('css', $this->testAttribute('account-menu-link')) as $entry) {
            if ($this->textOf($entry) === $label) {
                $this->clickAndNavigate($entry);

                return;
            }
        }

        throw new \RuntimeException(sprintf('The account menu has no entry "%s", it has: %s', $label, implode(', ', $this->getAccountMenuEntries())));
    }

    public function logOut(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('logout-button'), $this->header()));
    }

    public function search(string $term): void
    {
        $input = $this->waitForElement($this->testAttribute('search-input'), $this->header());

        if (!$input->isVisible()) {
            throw new \RuntimeException('The search of the header is hidden.');
        }

        $this->typeInto($input, $term);
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('search-submit'), $this->header()));
    }

    public function followLink(string $link): void
    {
        // on a phone the links are behind the menu button of the collapsed navigation
        $this->clickAndNavigate($this->revealCollapsed($this->waitForElement($this->testAttribute($this->linkAttribute($link)), $this->header())));
    }

    public function hasLink(string $link): bool
    {
        $element = $this->header()->find('css', $this->testAttribute($this->linkAttribute($link)));

        return null !== $element && $this->revealCollapsed($element)->isVisible();
    }

    private function openMiniCart(): void
    {
        $this->openDropdown($this->waitForVisible($this->testAttribute('mini-cart-toggle'), $this->miniCart()));
    }

    private function header(): NodeElement
    {
        return $this->waitForElement($this->testAttribute('header'));
    }

    private function miniCart(): NodeElement
    {
        return $this->waitForElement($this->testAttribute('mini-cart'), $this->header());
    }

    private function linkAttribute(string $link): string
    {
        return self::LINKS[strtolower($link)] ?? throw new \InvalidArgumentException(sprintf('The header has no link "%s" (%s).', $link, implode(', ', array_keys(self::LINKS))));
    }

    private function missing(string $testAttribute): never
    {
        throw new \RuntimeException(sprintf('The header has no element "%s" on %s.', $this->testAttribute($testAttribute), $this->describeCurrentPage()));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(HeaderElement::class, 'CoreShop\Behat\Element\Frontend\HeaderElement');
