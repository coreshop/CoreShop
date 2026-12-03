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
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Address\Model\AddressIdentifierInterface;
use CoreShop\Component\Address\Model\AddressInterface;
use CoreShop\Component\Address\Model\StateInterface;
use CoreShop\Component\Core\Model\CountryInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Model\DataObject\Folder;
use Webmozart\Assert\Assert;

final class AddressContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private FactoryInterface $addressFactory,
        private ?FactoryInterface $stateFactory = null,
        private ?FactoryInterface $addressIdentifierFactory = null,
        private ?EntityManagerInterface $entityManager = null,
    ) {
    }

    #[Given('/^the site has a state "([^"]+)" in (country "[^"]+")$/')]
    public function theSiteHasAState(string $name, CountryInterface $country): void
    {
        Assert::notNull($this->stateFactory);
        Assert::notNull($this->entityManager);

        /** @var StateInterface $state */
        $state = $this->stateFactory->createNew();
        $state->setName($name, 'en');
        $state->setIsoCode(strtoupper(substr($name, 0, 2)));
        $state->setCountry($country);
        $state->setActive(true);

        $this->entityManager->persist($state);
        $this->entityManager->flush();

        $this->sharedStorage->set('state', $state);
    }

    #[Given('/^the site has an address identifier "([^"]+)"$/')]
    public function theSiteHasAnAddressIdentifier(string $name): void
    {
        Assert::notNull($this->addressIdentifierFactory);
        Assert::notNull($this->entityManager);

        /** @var AddressIdentifierInterface $identifier */
        $identifier = $this->addressIdentifierFactory->createNew();
        $identifier->setName($name);
        $identifier->setActive(true);

        $this->entityManager->persist($identifier);
        $this->entityManager->flush();

        $this->sharedStorage->set('address-identifier', $identifier);
    }

    /**
     * Addresses get a random key, a fixed one makes the path of the address predictable.
     */
    #[Given('/^the (address) has the key "([^"]+)"$/')]
    public function theAddressHasTheKey(AddressInterface $address, string $key): void
    {
        $address->setKey($key);

        $this->saveAddress($address);
    }

    /**
     * Text fields of the address of the scenario: `firstname`, `lastname`, `company`, `phoneNumber`, `salutation`,
     * `street`, `number`, `postcode`, `city`.
     */
    #[Given('/^the (address) has these values:$/')]
    public function theAddressHasTheseValues(AddressInterface $address, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $field => $value) {
            $setter = 'set' . ucfirst((string) $field);
            Assert::methodExists($address, $setter, sprintf('An address has no field "%s".', $field));
            $address->$setter((string) $value);
        }

        $this->saveAddress($address);
    }

    #[Given('/^the (address) is in the state "([^"]+)"$/')]
    public function theAddressIsInTheState(AddressInterface $address, string $name): void
    {
        Assert::notNull($this->stateFactory);
        Assert::notNull($this->entityManager);

        $state = $this->entityManager->getRepository($this->stateFactory->createNew()::class)->findOneBy(['isoCode' => strtoupper(substr($name, 0, 2))]);

        Assert::isInstanceOf($state, StateInterface::class, sprintf('There is no state "%s".', $name));

        $address->setState($state);

        $this->saveAddress($address);
    }

    #[Given('/^the (address) has the address identifier "([^"]+)"$/')]
    public function theAddressHasTheAddressIdentifier(AddressInterface $address, string $name): void
    {
        Assert::notNull($this->addressIdentifierFactory);
        Assert::notNull($this->entityManager);

        $identifier = $this->entityManager->getRepository($this->addressIdentifierFactory->createNew()::class)->findOneBy(['name' => $name]);

        Assert::isInstanceOf($identifier, AddressIdentifierInterface::class, sprintf('There is no address identifier "%s".', $name));

        $address->setAddressIdentifier($identifier);

        $this->saveAddress($address);
    }

    #[Given('/^there is an address with (country "[^"]+"), "([^"]+)", "([^"]+)", "([^"]+)", "([^"]+)"$/')]
    public function thereIsAnAddress(CountryInterface $country, $postcode, $city, $street, $nr): void
    {
        $this->createAddress($country, $postcode, $city, $street, $nr);
    }

    private function createAddress(CountryInterface $country, string $postcode, string $city, string $street, string $nr): AddressInterface
    {
        /**
         * @var AddressInterface $address
         */
        $address = $this->addressFactory->createNew();

        $address->setCountry($country);
        $address->setPostcode($postcode);
        $address->setCity($city);
        $address->setStreet($street);
        $address->setNumber($nr);
        $address->setKey(uniqid());
        $address->setPublished(true);
        $address->setParent(Folder::getByPath('/'));

        $this->saveAddress($address);

        return $address;
    }

    private function saveAddress(AddressInterface $address): void
    {
        $address->save();

        $this->sharedStorage->set('address', $address);
    }
}
