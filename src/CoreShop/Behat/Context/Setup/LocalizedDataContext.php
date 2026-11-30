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
use CoreShop\Component\Address\Model\CountryInterface;
use CoreShop\Component\Core\Model\CarrierInterface;
use CoreShop\Component\Core\Model\CategoryInterface;
use CoreShop\Component\Core\Model\PaymentProviderInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use Doctrine\Persistence\ObjectManager;
use Pimcore\Model\DataObject\Concrete;

/**
 * Names in another language: the fixtures name countries, carriers and categories in English only (products in every
 * language). A product or category renamed here gets the slug of its new name in that language.
 */
final class LocalizedDataContext implements Context
{
    public function __construct(
        private ObjectManager $objectManager,
    ) {
    }

    #[Given('/^the (product "[^"]+") is called "([^"]*)" in "([a-z]{2})"$/')]
    public function theProductIsCalled(ProductInterface $product, string $name, string $language): void
    {
        $product->setName($name, $language);
        $this->saveWithNewSlug($product, $language);
    }

    #[Given('/^the (category "[^"]+") is called "([^"]*)" in "([a-z]{2})"$/')]
    public function theCategoryIsCalled(CategoryInterface $category, string $name, string $language): void
    {
        $category->setName($name, $language);
        $this->saveWithNewSlug($category, $language);
    }

    #[Given('/^the (country "[^"]+") is called "([^"]*)" in "([a-z]{2})"$/')]
    public function theCountryIsCalled(CountryInterface $country, string $name, string $language): void
    {
        $country->setName($name, $language);

        $this->objectManager->persist($country);
        $this->objectManager->flush();
    }

    #[Given('/^the (carrier "[^"]+") is called "([^"]*)" in "([a-z]{2})"$/')]
    public function theCarrierIsCalled(CarrierInterface $carrier, string $title, string $language): void
    {
        $carrier->setTitle($title, $language);

        $this->objectManager->persist($carrier);
        $this->objectManager->flush();
    }

    #[Given('/^the (payment provider "[^"]+") is called "([^"]*)" in "([a-z]{2})"$/')]
    public function thePaymentProviderIsCalled(PaymentProviderInterface $paymentProvider, string $title, string $language): void
    {
        $paymentProvider->setTitle($title, $language);

        $this->objectManager->persist($paymentProvider);
        $this->objectManager->flush();
    }

    /**
     * Slugs are kept once generated (an editor may have changed them): drop the one of the language, the slug
     * generator creates it from the new name when the object is saved.
     */
    private function saveWithNewSlug(ProductInterface|CategoryInterface $object, string $language): void
    {
        $object->setSlug([], $language);

        if ($object instanceof Concrete) {
            $object->save();
        }
    }
}
