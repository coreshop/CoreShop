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
use CoreShop\Behat\Element\Studio\ExchangeRatesElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the exchange rates panel, an inline editable table. Open it with
 * "I open the CoreShop exchange rates panel".
 */
final class ExchangeRateContext implements Context
{
    use StepArgumentTrait;

    private ?bool $saved = null;

    /**
     * Errors Studio showed when the last rate was not saved; they disappear after a few seconds.
     *
     * @var list<string>
     */
    private array $errors = [];

    public function __construct(
        private ExchangeRatesElementInterface $exchangeRates,
    ) {
    }

    #[When('/^I add an exchange rate of ("[^"]+") from ("[^"]+") to ("[^"]+")$/')]
    public function iAddAnExchangeRate(string $rate, string $from, string $to): void
    {
        $this->iTryToAddAnExchangeRate($rate, $from, $to);
        $this->assertSaved();
    }

    #[When('/^I try to add an exchange rate of ("[^"]*") from ("[^"]*") to ("[^"]*")$/')]
    public function iTryToAddAnExchangeRate(string $rate, string $from, string $to): void
    {
        $this->exchangeRates->startRate($this->unquote($from), $this->unquote($to), $this->unquote($rate));
        $this->confirm();
    }

    #[When('/^I change the exchange rate from ("[^"]+") to ("[^"]+") to ("[^"]+")$/')]
    public function iChangeTheExchangeRate(string $from, string $to, string $rate): void
    {
        $this->exchangeRates->changeRate($this->unquote($from), $this->unquote($to), $this->unquote($rate));
        $this->confirm();
        $this->assertSaved();
    }

    #[When('/^I delete the exchange rate from ("[^"]+") to ("[^"]+")$/')]
    public function iDeleteTheExchangeRate(string $from, string $to): void
    {
        $from = $this->unquote($from);
        $to = $this->unquote($to);

        $this->exchangeRates->deleteRate($from, $to);
    }

    #[Then('/^the exchange rates panel should list a rate of ("[^"]+") from ("[^"]+") to ("[^"]+")$/')]
    public function thePanelShouldListARate(string $rate, string $from, string $to): void
    {
        $rate = $this->unquote($rate);
        $from = $this->unquote($from);
        $to = $this->unquote($to);

        Assert::true(
            $this->exchangeRates->hasRate($from, $to, true),
            sprintf('The exchange rates panel does not list a rate from "%s" to "%s".', $from, $to),
        );

        $actual = $this->exchangeRates->getRate($from, $to);

        Assert::true(
            is_numeric($actual) && abs((float) $rate - (float) $actual) < 0.000001,
            sprintf('The rate from "%s" to "%s" should be %s, the panel shows "%s".', $from, $to, $rate, $actual),
        );
    }

    #[Then('/^the exchange rates panel should not list a rate from ("[^"]+") to ("[^"]+")$/')]
    public function thePanelShouldNotListARate(string $from, string $to): void
    {
        $from = $this->unquote($from);
        $to = $this->unquote($to);

        Assert::false(
            $this->exchangeRates->hasRate($from, $to, false),
            sprintf('The exchange rates panel lists a rate from "%s" to "%s".', $from, $to),
        );
    }

    #[Then('/^the exchange rate should have been rejected with ("[^"]+")$/')]
    public function theExchangeRateShouldHaveBeenRejectedWith(string $message): void
    {
        $message = $this->unquote($message);

        Assert::false($this->saved, 'The exchange rate has been saved.');
        Assert::inArray($message, $this->errors, sprintf('Studio did not show "%s", it showed: "%s".', $message, implode('", "', $this->errors)));
    }

    private function confirm(): void
    {
        $this->saved = $this->exchangeRates->confirmRate();
        $this->errors = $this->saved ? [] : $this->exchangeRates->getErrors();
    }

    private function assertSaved(): void
    {
        Assert::true($this->saved, sprintf('The exchange rate has not been saved, Studio shows: "%s".', implode('", "', $this->errors)));
    }
}
