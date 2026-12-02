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

/**
 * The header of every storefront page (`Header/*`, `Cart/_widget`, `Currency/_widget`,
 * `Customer/_userwidget`, `Customer/_header`, `Search/_widget`).
 */
interface HeaderElementInterface
{
    /**
     * Links of the header by what they lead to.
     */
    public const LINKS = [
        'home' => 'home-link',
        'wishlist' => 'wishlist-link',
        'cart list' => 'cart-list-link',
        'cart' => 'header-cart-link',
        'checkout' => 'header-checkout-link',
        'account' => 'header-account-link',
        'login' => 'login-link',
        'register' => 'register-link',
    ];

    public function getMiniCartCount(): int;

    /**
     * The total next to the cart icon, formatted as shown ("72,00 €").
     */
    public function getMiniCartTotal(): string;

    /**
     * @return list<array{name: string, quantity: string, total: string}> quantity as shown ("x2")
     */
    public function getMiniCartItems(): array;

    /**
     * Subtotal and total of the open mini cart, null while the cart is empty.
     *
     * @return array{subtotal: string, total: string}|null
     */
    public function getMiniCartTotals(): ?array;

    public function removeFromMiniCart(string $productName): void;

    /**
     * Follows "Cart" or "Checkout" of the mini cart.
     */
    public function followMiniCartLink(string $link): void;

    public function getCurrentCurrency(): string;

    /**
     * @return list<string> ISO codes
     */
    public function getCurrencies(): array;

    public function switchCurrency(string $isoCode): void;

    public function getCurrentLocale(): string;

    /**
     * @return list<string>
     */
    public function getLocales(): array;

    public function switchLocale(string $locale): void;

    public function isLoggedIn(): bool;

    /**
     * "Hi, John Doe" of the account menu.
     */
    public function getAccountGreeting(): string;

    /**
     * Labels of the entries of the account menu (without "Log out").
     *
     * @return list<string>
     */
    public function getAccountMenuEntries(): array;

    public function openAccountMenuEntry(string $label): void;

    public function logOut(): void;

    public function search(string $term): void;

    /**
     * Follows a link of {@see self::LINKS}.
     */
    public function followLink(string $link): void;

    public function hasLink(string $link): bool;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(HeaderElementInterface::class, 'CoreShop\Behat\Element\Frontend\HeaderElementInterface');
