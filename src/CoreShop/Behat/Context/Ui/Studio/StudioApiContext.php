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

namespace CoreShop\Behat\Context\Ui\Studio;

use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StudioApiContext as BaseStudioApiContext;
use CoreShop\Component\Core\Model\ProductStoreValuesInterface;
use Webmozart\Assert\Assert;

/**
 * The Studio API steps of the testing kit ({@see BaseStudioApiContext}) plus the ids of CoreShop's
 * store values: `{id:store values:T-Shirt in Austria}`.
 */
final class StudioApiContext extends BaseStudioApiContext
{
    protected function findId(string $resource, string $name): int
    {
        if ('store values' === $resource) {
            return $this->findStoreValuesId($name);
        }

        return parent::findId($resource, $name);
    }

    /**
     * The store values of a product in a store, named "<product> in <store>".
     */
    private function findStoreValuesId(string $name): int
    {
        Assert::true($this->repositories->has('store values'), 'The resource "store values" is not configured.');
        Assert::contains($name, ' in ', sprintf('Name store values as "<product> in <store>", not "%s".', $name));
        [$product, $store] = array_map('trim', explode(' in ', $name, 2));

        foreach ($this->repositories->get('store values')->findAll() as $storeValues) {
            if ($storeValues instanceof ProductStoreValuesInterface &&
                $product === $storeValues->getProduct()?->getName() &&
                $store === $storeValues->getStore()?->getName()) {
                return (int) $storeValues->getId();
            }
        }

        throw new \RuntimeException(sprintf('There are no store values of "%s".', $name));
    }
}
