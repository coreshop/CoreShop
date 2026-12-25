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
use CoreShop\Component\Core\Model\CurrencyInterface;
use CoreShop\Component\Currency\Converter\CurrencyConverter;
use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\ExchangeRateInterface;
use CoreShop\Component\Currency\Repository\ExchangeRateRepositoryInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Doctrine\Persistence\ObjectManager;
use Webmozart\Assert\Assert;

final class ExchangeRateContext implements Context
{
    public function __construct(
        private ObjectManager $objectManager,
        private FactoryInterface $exchangeRateFactory,
        private ?ExchangeRateRepositoryInterface $exchangeRateRepository = null,
        private ?CurrencyConverterInterface $currencyConverter = null,
    ) {
    }

    #[Given('/^the (currency "[^"]+") has a exchange-rate to (currency "[^"]+") of "([^"]+)"$/')]
    #[Given('/^the (currency) has a exchange-rate to (currency "[^"]+") of "([^"]+)"$/')]
    public function currencyHasExchangeRateTo(CurrencyInterface $fromCurrency, CurrencyInterface $toCurrency, float $rate): void
    {
        /**
         * @var ExchangeRateInterface $exchangeRate
         */
        $exchangeRate = $this->exchangeRateFactory->createNew();
        $exchangeRate->setFromCurrency($fromCurrency);
        $exchangeRate->setToCurrency($toCurrency);
        $exchangeRate->setExchangeRate($rate);

        $this->objectManager->persist($exchangeRate);
        $this->objectManager->flush();
    }

    /**
     * Changes an existing exchange rate, e.g. between placing and cancelling an order. The currency converter keeps
     * the exchange rates it has read for the lifetime of the container, so they are dropped as well: the next
     * conversion reads the new rate.
     */
    #[Given('/^the exchange-rate of (currency "[^"]+") to (currency "[^"]+") changes to "([^"]+)"$/')]
    public function theExchangeRateChangesTo(CurrencyInterface $fromCurrency, CurrencyInterface $toCurrency, float $rate): void
    {
        Assert::notNull($this->exchangeRateRepository);

        $exchangeRate = $this->exchangeRateRepository->findOneWithCurrencyPair($fromCurrency, $toCurrency);

        Assert::isInstanceOf($exchangeRate, ExchangeRateInterface::class, sprintf('There is no exchange rate from "%s" to "%s".', $fromCurrency->getIsoCode(), $toCurrency->getIsoCode()));

        $exchangeRate->setExchangeRate($rate);

        $this->objectManager->persist($exchangeRate);
        $this->objectManager->flush();

        if ($this->currencyConverter instanceof CurrencyConverter) {
            (new \ReflectionProperty(CurrencyConverter::class, 'cache'))->setValue($this->currencyConverter, []);
        }
    }
}
