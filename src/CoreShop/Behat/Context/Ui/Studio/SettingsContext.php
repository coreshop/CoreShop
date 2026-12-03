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
use CoreShop\Behat\Element\Studio\SettingsElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the CoreShop settings panel, see {@see SettingsElementInterface}. Open it with
 * `When I open the CoreShop settings panel`; its fields are set and read with the steps of
 * {@see FormContext} (`guest_checkout`, `order_prefix`, ... in the sections `base`, `category`,
 * `quote`, `order`, `invoice`, `shipping`).
 */
final class SettingsContext implements Context
{
    use StepArgumentTrait;

    public function __construct(
        private SettingsElementInterface $settings,
    ) {
    }

    #[When('/^I open the settings of the store ("[^"]+")$/')]
    public function iOpenTheSettingsOfTheStore(string $store): void
    {
        $this->settings->openStore($this->unquote($store));
    }

    #[Then('/^the settings of the store ("[^"]+") should be open$/')]
    public function theSettingsOfTheStoreShouldBeOpen(string $store): void
    {
        Assert::same($this->settings->getOpenStore(), $this->unquote($store));
    }

    #[Then('/^the settings should list the stores ("[^"]+")$/')]
    public function theSettingsShouldListTheStores(string $stores): void
    {
        Assert::same(
            $this->settings->getStores(),
            array_map('trim', explode(',', $this->unquote($stores))),
        );
    }

    #[Then('the settings should say that there are no stores')]
    public function theSettingsShouldSayThatThereAreNoStores(): void
    {
        Assert::true($this->settings->hasNoStoresHint(), 'The settings do not say that there are no stores.');
    }

    #[When('I save the settings')]
    public function iSaveTheSettings(): void
    {
        Assert::true(
            $this->settings->save(),
            sprintf('Studio did not confirm saving the settings: "%s".', implode('", "', $this->settings->getErrors())),
        );
    }

    #[When('I reload the settings')]
    public function iReloadTheSettings(): void
    {
        $this->settings->reload();
    }
}
