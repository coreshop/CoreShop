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

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class ProductListingElement extends Element implements ProductListingElementInterface
{
    use FrontendInteractionTrait;

    public function getProductNames(): array
    {
        return array_values(array_map(
            static fn (NodeElement $tile): string => (string) $tile->getAttribute('data-test-product-tile'),
            $this->getDocument()->findAll('css', $this->testAttribute('product-tile')),
        ));
    }

    public function getTilePrices(string $product): array
    {
        $tile = $this->tile($product);
        $price = $tile->find('css', $this->testAttribute('product-price'));
        $old = [];

        // The struck-through price before discounts and the retail price; the discount amount
        // "(-€10.00)" carries the same attribute as the price before discounts.
        foreach ($tile->findAll('css', $this->testAttribute('product-discount') . ', ' . $this->testAttribute('product-original-price')) as $element) {
            if (str_starts_with($this->textOf($element), '(')) {
                continue;
            }

            $old[] = $this->textOf($element);
        }

        return [
            'price' => null !== $price ? str_replace(["\u{00A0}", "\u{202F}"], ' ', (string) $price->getAttribute('data-test-product-price')) : null,
            'old' => $old,
        ];
    }

    public function canAddToCart(string $product): bool
    {
        return null !== $this->tile($product)->find('css', $this->testAttribute('add-to-cart'));
    }

    public function addToCart(string $product): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('add-to-cart'), $this->tile($product)));
    }

    public function openProduct(string $product): void
    {
        $tile = $this->tile($product);

        foreach ($tile->findAll('css', 'a[href]') as $link) {
            if ($this->textOf($link) === $product && $link->isVisible()) {
                $this->clickAndNavigate($link);

                return;
            }
        }

        throw new \RuntimeException(sprintf('The tile of "%s" has no link with the product name.', $product));
    }

    public function getViewMode(): ?string
    {
        $active = $this->getDocument()->find('css', $this->testAttribute('view-active'));

        return $active?->getAttribute('data-test-view-active');
    }

    public function switchView(string $mode): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('view-' . $mode)));
    }

    public function getSortOptions(): array
    {
        return $this->optionLabels($this->sortSelect());
    }

    public function getSelectedSort(): string
    {
        return $this->selectedLabel($this->sortSelect());
    }

    public function sortBy(string $label): void
    {
        $this->chooseOption($this->sortSelect(), $label);
    }

    public function getPerPageOptions(): array
    {
        return $this->optionLabels($this->perPageSelect());
    }

    public function getSelectedPerPage(): string
    {
        return $this->selectedLabel($this->perPageSelect());
    }

    public function showPerPage(string $perPage): void
    {
        $this->chooseOption($this->perPageSelect(), $perPage);
    }

    public function getWishlistState(string $product): ?string
    {
        $tile = $this->tile($product);

        return match (true) {
            null !== $tile->find('css', $this->testAttribute('wishlist-remove-button')) => 'remove',
            null !== $tile->find('css', $this->testAttribute('add-to-wishlist')) => 'add',
            default => null,
        };
    }

    public function addToWishlist(string $product): void
    {
        $this->clickAndNavigate($this->waitForElement($this->testAttribute('add-to-wishlist'), $this->tile($product)));
    }

    public function removeFromWishlist(string $product): void
    {
        $this->clickAndNavigate($this->waitForElement($this->testAttribute('wishlist-remove-button'), $this->tile($product)));
    }

    private function tile(string $product): NodeElement
    {
        return $this->waitForElement($this->testAttribute('product-tile', $product));
    }

    private function sortSelect(): NodeElement
    {
        return $this->waitForElement($this->testAttribute('order-selection'));
    }

    private function perPageSelect(): NodeElement
    {
        return $this->waitForElement($this->testAttribute('per-page-selection'));
    }

    /**
     * @return list<string>
     */
    private function optionLabels(NodeElement $select): array
    {
        return array_values(array_map(fn (NodeElement $option): string => $this->textOf($option), $select->findAll('css', 'option')));
    }

    /**
     * The option the browser shows: the selected one, the first without a selection.
     */
    private function selectedLabel(NodeElement $select): string
    {
        $options = $select->findAll('css', 'option');

        foreach ($options as $option) {
            if ($option->isSelected()) {
                return $this->textOf($option);
            }
        }

        return isset($options[0]) ? $this->textOf($options[0]) : '';
    }

    /**
     * The selects of the listing reload the page with the new value (`shop.js`, class `site-reload`).
     */
    private function chooseOption(NodeElement $select, string $label): void
    {
        foreach ($select->findAll('css', 'option') as $option) {
            if ($this->textOf($option) === $label || $option->getValue() === $label) {
                $value = (string) $option->getValue();
                $this->scrollToCenter($select);
                $this->navigate(static fn () => $select->selectOption($value), sprintf('Choosing "%s"', $label));

                return;
            }
        }

        throw new \RuntimeException(sprintf('The select offers no "%s", it offers %s.', $label, implode(', ', $this->optionLabels($select))));
    }
}
