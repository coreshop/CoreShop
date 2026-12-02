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
 * The category navigation of the storefront: the main menu below the header
 * (`Category/_menu`: first-level categories of the store, a dropdown with the child categories),
 * the category menu of the left column (`Category/_menu-left`: first-level categories and the
 * children of the active one) and the breadcrumbs of a category page.
 */
interface CategoryNavigationElementInterface
{
    /**
     * @return list<string> names of the first-level entries
     */
    public function getMainMenuCategories(): array;

    /**
     * @return list<string> names in the dropdown of a main menu entry (empty without dropdown)
     */
    public function getMainMenuChildren(string $category): array;

    /**
     * Opens a category from the main menu: a first-level entry, or an entry of a dropdown
     * (opened first).
     */
    public function openFromMainMenu(string $category): void;

    /**
     * @return list<string> names of the entries of the category menu, in order
     */
    public function getCategoryMenu(): array;

    public function getActiveCategoryMenuEntry(): ?string;

    public function openFromCategoryMenu(string $category): void;

    /**
     * @return list<string>
     */
    public function getBreadcrumbs(): array;

    public function followBreadcrumb(string $name): void;
}
