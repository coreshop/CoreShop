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
use CoreShop\Component\Customer\Model\CustomerGroupInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Pimcore\File;
use Pimcore\Model\DataObject\Folder;
use Pimcore\Model\DataObject\Service;

final class CustomerGroupContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private FactoryInterface $customerGroupFactory,
    ) {
    }

    #[Given('/^the site has a customer-group "([^"]+)"$/')]
    public function theSiteHasACustomerGroup(string $name): void
    {
        $group = $this->createCustomerGroup($name);

        $this->saveCustomerGroup($group);
    }

    /**
     * The Studio panel lists the customer groups of the configured folder
     * (`coreshop.folder.customer_group`, "coreshop/customer_groups" by default).
     */
    #[Given('/^the site has a customer-group "([^"]+)" in the folder "([^"]+)"$/')]
    public function theSiteHasACustomerGroupInFolder(string $name, string $folder): void
    {
        $group = $this->createCustomerGroup($name, Service::createFolderByPath('/' . trim($folder, '/')));

        $this->saveCustomerGroup($group);
    }

    /**
     * Customer groups are created unpublished: Pimcore hides unpublished objects in relations outside
     * of the admin, so the storefront sees a customer without the group until it is published.
     */
    #[Given('/^the (customer-group "[^"]+") is published$/')]
    public function theCustomerGroupIsPublished(CustomerGroupInterface $group): void
    {
        $group->setPublished(true);
        $group->save();
    }

    private function createCustomerGroup(string $name, ?Folder $parent = null): CustomerGroupInterface
    {
        /** @var CustomerGroupInterface $group */
        $group = $this->customerGroupFactory->createNew();
        $group->setKey(File::getValidFilename($name));
        $group->setParent($parent ?? Folder::getByPath('/'));
        $group->setName($name);

        return $group;
    }

    private function saveCustomerGroup(CustomerGroupInterface $group): void
    {
        $group->save();

        $this->sharedStorage->set('customer_group', $group);
    }
}
