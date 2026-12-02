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

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Exception\ElementNotFoundException;
use CoreShop\Bundle\TestBundle\Page\Frontend\AbstractFrontendPage;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use CoreShop\Bundle\TestBundle\Service\DriverHelper;

class WishlistPage extends AbstractFrontendPage implements WishlistPageInterface
{
    use FrontendInteractionTrait;

    public function openUnlessShown(): void
    {
        if (!in_array($this->currentRoute(), ['coreshop_wishlist_summary', 'coreshop_wishlist_summary_identifier'], true)) {
            $this->open();
        }
    }

    public function getProductNames(): array
    {
        return array_values(array_map(
            static fn (NodeElement $row): string => (string) $row->getAttribute('data-test-wishlist-item-row'),
            $this->getDocument()->findAll('css', $this->testAttribute('wishlist-item-row')),
        ));
    }

    public function getRemovableProductNames(): array
    {
        return array_values(array_map(
            static fn (NodeElement $button): string => (string) $button->getAttribute('data-test-wishlist-remove-button'),
            $this->getDocument()->findAll('css', $this->testAttribute('wishlist-items') . ' ' . $this->testAttribute('wishlist-remove-button')),
        ));
    }

    public function showsShareLink(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('share-wishlist-link'));
    }

    public function getRouteName(): string
    {
        return 'coreshop_wishlist_summary';
    }

    public function isEmpty(): bool
    {
        return str_contains($this->getElement('wishlist_empty')->getText(), 'Your wishlist is empty');
    }

    public function hasItemNamed(string $name): bool
    {
        return $this->hasItemWith($name, '[data-test-wishlist-item-name]');
    }

    public function removeProduct(string $productName): void
    {
        DriverHelper::waitForNavigation($this->getSession(), fn () => $this->getElement('delete_button', ['%name%' => $productName])->press());
    }

    /**
     * @throws ElementNotFoundException
     */
    private function hasItemWith(string $attributeName, string|array $selector): bool
    {
        $itemsAttributes = $this->getElement('wishlist_items')->findAll('css', $selector);

        foreach ($itemsAttributes as $itemAttribute) {
            if ($attributeName === $itemAttribute->getText()) {
                return true;
            }
        }

        return false;
    }

    public function hasShareWishlistLink(): bool
    {
        $this->getElement('share_wishlist_link');

        return true;
    }

    public function getShareWishlistLink(): string
    {
        return $this->getElement('share_wishlist_link')->getValue();
    }

    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'wishlist_empty' => '[data-test-wishlist-empty]',
            'share_wishlist_link' => '[data-test-share-wishlist-link]',
            'wishlist_items' => '[data-test-wishlist-items]',
            'delete_button' => '[data-test-wishlist-remove-button="%name%"]',
        ]);
    }
}
