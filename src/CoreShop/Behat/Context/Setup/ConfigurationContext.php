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
use CoreShop\Component\Core\Configuration\ConfigurationService;
use CoreShop\Component\Core\Model\StoreInterface;

final class ConfigurationContext implements Context
{
    public function __construct(
        private ConfigurationService $configurationService,
    ) {
    }

    #[Given('configuration guest checkout is enabled')]
    #[Given('/^configuration guest checkout is enabled for (store "[^"]+")$/')]
    public function configurationGuestCheckoutIsEnabled(?StoreInterface $store = null): void
    {
        if ($store !== null) {
            $this->configurationService->setForStore('system.guest.checkout', true, $store);
        } else {
            $this->configurationService->set('system.guest.checkout', true);
        }
    }

    /**
     * Configuration that applies to every store without one of its own. Values are JSON where
     * they can be read as JSON (`true`, `12`, `[12, 24]`), strings otherwise.
     */
    #[Given('the site has the configuration:')]
    public function theSiteHasTheConfiguration(TableNode $table): void
    {
        foreach ($table->getRowsHash() as $key => $value) {
            $this->configurationService->set($key, $this->parseValue($value));
        }
    }

    #[Given('/^the (store "[^"]+") has the configuration:$/')]
    public function theStoreHasTheConfiguration(StoreInterface $store, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $key => $value) {
            $this->configurationService->setForStore($key, $this->parseValue($value), $store);
        }
    }

    #[Given('/^the configuration "([^"]+)" of the (store "[^"]+") is removed$/')]
    public function theConfigurationOfTheStoreIsRemoved(string $key, StoreInterface $store): void
    {
        $this->configurationService->removeForStore($key, $store);
    }

    private function parseValue(string $value): mixed
    {
        try {
            return json_decode($value, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }
}
