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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Configuration\ConfigurationService;
use CoreShop\Component\Core\Model\CategoryInterface;
use CoreShop\Component\Core\Model\StoreInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Pimcore\File;
use Pimcore\Model\DataObject\Folder;

final class CategoryContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private FactoryInterface $categoryFactory,
        private ConfigurationService $configurationService,
    ) {
    }

    #[Given('/^the site has a configuration$/')]
    public function thisSiteHasAFixture(): void
    {
        $configurations = [
            'system.guest.checkout' => true,
            'system.category.list.mode' => 'list',
            'system.category.list.per_page' => [12, 24, 36],
            'system.category.list.per_page.default' => 12,
            'system.category.grid.per_page' => [5, 10, 15, 20, 25],
            'system.category.grid.per_page.default' => 10,
            'system.category.variant_mode' => 'hide',
            'system.order.prefix' => 'O',
            'system.order.suffix' => '',
            'system.quote.prefix' => 'Q',
            'system.quote.suffix' => '',
            'system.invoice.prefix' => 'IN',
            'system.invoice.suffix' => '',
            'system.invoice.wkhtml' => '-T 40mm -B 15mm -L 10mm -R 10mm --header-spacing 5 --footer-spacing 5',
            'system.shipment.prefix' => 'SH',
            'system.shipment.suffix' => '',
            'system.shipment.wkhtml' => '-T 40mm -B 15mm -L 10mm -R 10mm --header-spacing 5 --footer-spacing 5',
        ];

        foreach ($configurations as $key => $value) {
            $this->configurationService->set($key, $value);
        }
    }

    #[Given('/^the site has a category "([^"]+)"$/')]
    public function theSiteHasACategory(string $categoryName): void
    {
        $category = $this->createCategory($categoryName);

        $this->saveCategory($category);
    }

    #[Given('/^the site has two categories "([^"]+)" and "([^"]+)"$/')]
    public function theSiteHasTwoCategories(string $categoryName, string $categoryName2): void
    {
        $category = $this->createCategory($categoryName);
        $category2 = $this->createCategory($categoryName2);

        $this->saveCategory($category);
        $this->saveCategory($category2);
    }

    #[Given('/^the (category) is child of (category "[^"]+")$/')]
    #[Given('/^the (category "[^"]+") is child of (category "[^"]+")$/')]
    public function categoryIsChildOfAnotherCategory(CategoryInterface $child, CategoryInterface $parent): void
    {
        $child->setParent($parent);

        $this->saveCategory($child);
    }

    #[Given('/^the (category "[^"]+") is not published$/')]
    public function theCategoryIsNotPublished(CategoryInterface $category): void
    {
        $category->setPublished(false);
        $category->save();
    }

    #[Given('/^the (category "[^"]+") is only available for (store "[^"]+")$/')]
    public function theCategoryIsOnlyAvailableForStore(CategoryInterface $category, StoreInterface $store): void
    {
        $category->setStores([$store->getId()]);
        $category->save();
    }

    #[Given('/^the (category "[^"]+") is also available for (store "[^"]+")$/')]
    public function theCategoryIsAlsoAvailableForStore(CategoryInterface $category, StoreInterface $store): void
    {
        $stores = array_map('intval', $category->getStores() ?? []);
        $stores[] = (int) $store->getId();

        $category->setStores(array_values(array_unique($stores)));
        $category->save();
    }

    /**
     * SEO data and the description of a category (English): the meta title and description win over the name and
     * the description (without HTML) in the page title, the meta description and the og:* tags.
     */
    #[Given('/^the (category "[^"]+") has the (meta title|meta description|description) "([^"]*)"$/')]
    public function theCategoryHasTheText(CategoryInterface $category, string $field, string $value): void
    {
        match ($field) {
            'meta title' => $category->setPimcoreMetaTitle($value, 'en'),
            'meta description' => $category->setPimcoreMetaDescription($value, 'en'),
            default => $category->setDescription($value, 'en'),
        };

        $category->save();
    }

    private function createCategory(string $categoryName, ?StoreInterface $store = null): CategoryInterface
    {
        if (null === $store && $this->sharedStorage->has('store')) {
            $store = $this->sharedStorage->get('store');
        }

        /** @var CategoryInterface $category */
        $category = $this->categoryFactory->createNew();
        $category->setKey(File::getValidFilename($categoryName));
        $category->setParent(Folder::getByPath('/'));
        $category->setName($categoryName, 'en');

        if (null !== $store) {
            $category->setStores([$store->getId()]);
        }

        return $category;
    }

    private function saveCategory(CategoryInterface $category): void
    {
        $category->setPublished(true);
        $category->save();
        $this->sharedStorage->set('category', $category);
    }
}
