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

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\StoreValuesElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the store values of the object that is open in the data object editor: the price
 * per store and the prices per unit. They work on the field "storeValues", the name the field
 * has in the product class of CoreShop.
 */
final class StoreValuesContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    private const FIELD = 'storeValues';

    public function __construct(
        private StoreValuesElementInterface $storeValues,
        private FormElementInterface $form,
    ) {
    }

    #[When('/^I open the store ("[^"]+") of the store values$/')]
    public function iOpenTheStore(string $store): void
    {
        $this->storeValues->openStore(self::FIELD, $this->unquote($store));
    }

    #[When('/^I set the price of the store ("[^"]+") to ("[^"]*")$/')]
    public function iSetThePriceOfTheStore(string $store, string $price): void
    {
        $this->storeValues->setPrice(self::FIELD, $this->unquote($store), $this->unquote($price));
    }

    #[When('/^I type ("[^"]*") as the price of the store ("[^"]+")$/')]
    public function iTypeAsThePriceOfTheStore(string $price, string $store): void
    {
        $this->form->type('price', $this->unquote($price), $this->storeValues->openStore(self::FIELD, $this->unquote($store)));
    }

    #[When('/^I set the price of the unit ("[^"]+") in the store ("[^"]+") to ("[^"]*")$/')]
    public function iSetThePriceOfTheUnit(string $unit, string $store, string $price): void
    {
        $this->storeValues->setUnitPrice(self::FIELD, $this->unquote($store), $this->unquote($unit), $this->unquote($price));
    }

    #[Then('/^the store values should have the stores ("[^"]+")$/')]
    public function theStoreValuesShouldHaveTheStores(string $stores): void
    {
        $expected = array_map('trim', explode(',', $this->unquote($stores)));
        $actual = $this->waitFor(
            fn (): array => $this->storeValues->getStores(self::FIELD),
            static fn (array $actual): bool => $expected === $actual,
        );

        Assert::same($actual, $expected, sprintf('The store values should have the stores "%s", they have "%s".', implode(', ', $expected), implode(', ', $actual)));
    }

    #[Then('/^the price of the store ("[^"]+") should be ("[^"]*")$/')]
    public function thePriceOfTheStoreShouldBe(string $store, string $price): void
    {
        $store = $this->unquote($store);
        $price = $this->unquote($price);

        // The text of the input is compared, not the number: "383.1" is not "383.10".
        $actual = $this->waitFor(
            fn (): string => $this->storeValues->getPrice(self::FIELD, $store),
            static fn (string $actual): bool => $price === $actual,
        );

        Assert::same($actual, $price, sprintf('The price of the store "%s" should be "%s", it is "%s".', $store, $price, $actual));
    }

    #[Then('/^the price of the store ("[^"]+") should be shown in ("[^"]+")$/')]
    public function thePriceOfTheStoreShouldBeShownIn(string $store, string $currency): void
    {
        $store = $this->unquote($store);
        $currency = $this->unquote($currency);
        $actual = $this->storeValues->getCurrency(self::FIELD, $store);

        Assert::same($actual, $currency, sprintf('The price of the store "%s" should be shown in "%s", it is shown in "%s".', $store, $currency, $actual));
    }

    #[Then('/^the store ("[^"]+") should list prices for the units ("[^"]+")$/')]
    public function theStoreShouldListPricesForTheUnits(string $store, string $units): void
    {
        $store = $this->unquote($store);
        $expected = array_map('trim', explode(',', $this->unquote($units)));
        $actual = $this->waitFor(
            fn (): array => $this->storeValues->getUnits(self::FIELD, $store),
            static fn (array $actual): bool => $expected === $actual,
        );

        Assert::same($actual, $expected, sprintf('The store "%s" should list prices for the units "%s", it lists "%s".', $store, implode(', ', $expected), implode(', ', $actual)));
    }

    #[Then('/^the store ("[^"]+") should list no unit prices$/')]
    public function theStoreShouldListNoUnitPrices(string $store): void
    {
        $store = $this->unquote($store);
        $actual = $this->waitFor(
            fn (): array => $this->storeValues->getUnits(self::FIELD, $store),
            static fn (array $actual): bool => [] === $actual,
        );

        Assert::isEmpty($actual, sprintf('The store "%s" should list no unit prices, it lists "%s".', $store, implode(', ', $actual)));
    }

    #[Then('/^the price of the unit ("[^"]+") in the store ("[^"]+") should be ("[^"]*")$/')]
    public function thePriceOfTheUnitShouldBe(string $unit, string $store, string $price): void
    {
        $unit = $this->unquote($unit);
        $store = $this->unquote($store);
        $price = $this->unquote($price);

        $actual = $this->waitFor(
            fn (): string => $this->storeValues->getUnitPrice(self::FIELD, $store, $unit),
            static fn (string $actual): bool => $price === $actual,
        );

        Assert::same($actual, $price, sprintf('The price of the unit "%s" in the store "%s" should be "%s", it is "%s".', $unit, $store, $price, $actual));
    }

    #[Then('/^the unit ("[^"]+") in the store ("[^"]+") should have the conversion rate ("[^"]+")$/')]
    public function theUnitShouldHaveTheConversionRate(string $unit, string $store, string $rate): void
    {
        $unit = $this->unquote($unit);
        $store = $this->unquote($store);
        $rate = $this->unquote($rate);
        $actual = $this->storeValues->getUnitConversionRate(self::FIELD, $store, $unit);

        Assert::true(
            is_numeric($actual) && (float) $actual === (float) $rate,
            sprintf('The unit "%s" in the store "%s" should have the conversion rate "%s", it shows "%s".', $unit, $store, $rate, $actual),
        );
    }
}
