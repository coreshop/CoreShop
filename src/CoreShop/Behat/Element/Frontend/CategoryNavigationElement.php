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

final class CategoryNavigationElement extends Element implements CategoryNavigationElementInterface
{
    use FrontendInteractionTrait;

    public function getMainMenuCategories(): array
    {
        return $this->attributeValues($this->testAttribute('category-menu-top'), 'data-test-category-menu-top');
    }

    public function getMainMenuChildren(string $category): array
    {
        $menu = $this->mainMenuEntry($category)->getParent()->find('css', '.dropdown-menu');

        if (null === $menu) {
            return [];
        }

        return array_values(array_map(
            static fn (NodeElement $link): string => (string) $link->getAttribute('data-test-category-menu-top-child'),
            $menu->findAll('css', $this->testAttribute('category-menu-top-child')),
        ));
    }

    public function openFromMainMenu(string $category): void
    {
        foreach ($this->getDocument()->findAll('css', $this->testAttribute('category-menu-top')) as $entry) {
            $isDropdown = null !== $entry->getAttribute('data-bs-toggle');

            if (!$isDropdown && $entry->getAttribute('data-test-category-menu-top') === $category) {
                $this->clickAndNavigate($this->revealCollapsed($entry));

                return;
            }

            if ($isDropdown && null !== $entry->getParent()->find('css', $this->testAttribute('category-menu-top-child', $category))) {
                $menu = $this->openDropdown($this->revealCollapsed($entry));
                $this->clickAndNavigate($this->waitForVisible($this->testAttribute('category-menu-top-child', $category), $menu));

                return;
            }
        }

        throw new \RuntimeException(sprintf('The main menu has no entry "%s" (it offers %s).', $category, implode(', ', $this->getMainMenuCategories())));
    }

    public function getCategoryMenu(): array
    {
        return $this->attributeValues($this->testAttribute('category-menu-left'), 'data-test-category-menu-left');
    }

    public function getActiveCategoryMenuEntry(): ?string
    {
        $active = $this->getDocument()->find('css', $this->testAttribute('category-menu-left-active'));

        return $active?->getAttribute('data-test-category-menu-left');
    }

    public function openFromCategoryMenu(string $category): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('category-menu-left', $category)));
    }

    public function getBreadcrumbs(): array
    {
        return $this->attributeValues($this->testAttribute('breadcrumbs') . ' ' . $this->testAttribute('breadcrumb'), 'data-test-breadcrumb');
    }

    public function followBreadcrumb(string $name): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('breadcrumbs') . ' ' . $this->testAttribute('breadcrumb', $name)));
    }

    private function mainMenuEntry(string $category): NodeElement
    {
        return $this->waitForElement($this->testAttribute('category-menu-top', $category));
    }

    /**
     * @return list<string>
     */
    private function attributeValues(string $css, string $attribute): array
    {
        return array_values(array_map(
            static fn (NodeElement $element): string => (string) $element->getAttribute($attribute),
            $this->getDocument()->findAll('css', $css),
        ));
    }
}
