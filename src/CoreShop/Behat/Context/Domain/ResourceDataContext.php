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

namespace CoreShop\Behat\Context\Domain;

use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Context\Domain\ResourceDataContext as BaseResourceDataContext;
use Webmozart\Assert\Assert;

/**
 * The generic DB assertions of the testing kit ({@see BaseResourceDataContext}) plus CoreShop's
 * exchange rates, which have no name of their own.
 */
final class ResourceDataContext extends BaseResourceDataContext
{
    #[Then('/^there should be a stored exchange rate of ("[^"]+") from ("[^"]+") to ("[^"]+")$/')]
    public function thereShouldBeAnExchangeRate(string $rate, string $from, string $to): void
    {
        [$rate, $from, $to] = [trim($rate, '"'), trim($from, '"'), trim($to, '"')];

        $rates = $this->findExchangeRates($from, $to);

        Assert::same(count($rates), 1, sprintf('%d exchange rates from "%s" to "%s" have been found, expected one.', count($rates), $from, $to));
        Assert::true(
            $this->sameValue($rate, $this->normalize($this->read($rates[0], 'exchangeRate'))),
            sprintf('The exchange rate from "%s" to "%s" is %s, not %s.', $from, $to, $this->normalize($this->read($rates[0], 'exchangeRate')), $rate),
        );
    }

    #[Then('/^there should be no stored exchange rate from ("[^"]+") to ("[^"]+")$/')]
    public function thereShouldBeNoExchangeRate(string $from, string $to): void
    {
        [$from, $to] = [trim($from, '"'), trim($to, '"')];

        Assert::count($this->findExchangeRates($from, $to), 0, sprintf('There is an exchange rate from "%s" to "%s".', $from, $to));
    }

    /**
     * @return list<object>
     */
    private function findExchangeRates(string $from, string $to): array
    {
        return array_values(array_filter(
            $this->all('exchange rate'),
            fn (object $rate): bool => $from === $this->read($rate, 'fromCurrency.name') && $to === $this->read($rate, 'toCurrency.name'),
        ));
    }
}
