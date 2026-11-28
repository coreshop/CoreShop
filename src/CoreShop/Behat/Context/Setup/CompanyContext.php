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
use CoreShop\Component\Core\Model\CustomerInterface;
use CoreShop\Component\Customer\Model\CompanyInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Pimcore\File;
use Pimcore\Model\DataObject\Folder;

final class CompanyContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private FactoryInterface $companyFactory,
    ) {
    }

    /**
     * The company is saved below "/" with its name as key, the way Pimcore normalizes it ("Other Corp" => "/other-corp").
     */
    #[Given('/^the site has a company "([^"]+)"$/')]
    public function theSiteHasACompany(string $name): void
    {
        /** @var CompanyInterface $company */
        $company = $this->companyFactory->createNew();
        $company->setName($name);
        $company->setKey(File::getValidFilename($name));
        $company->setParent(Folder::getByPath('/'));
        $company->setPublished(true);
        $company->save();

        $this->sharedStorage->set('company', $company);
    }

    #[Given('/^the (customer "[^"]+") belongs to the company$/')]
    public function theCustomerBelongsToTheCompany(CustomerInterface $customer): void
    {
        $customer->setCompany($this->sharedStorage->get('company'));
        $customer->save();
    }
}
