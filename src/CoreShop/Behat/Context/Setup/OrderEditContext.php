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
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use CoreShop\Behat\Service\Order\OrderEditSwitch;
use Pimcore\Model\Tool\SettingsStore;

/**
 * Switches `core_shop_order.allow_order_edit` for the scenario, in the web server and in the Behat process
 * ({@see OrderEditSwitch}). Every scenario starts with the configured value, and the switch is removed after it
 * (the next scenario on the same database may belong to a suite without this context).
 */
final class OrderEditContext implements Context
{
    #[BeforeScenario]
    #[AfterScenario]
    public function resetTheSwitch(): void
    {
        SettingsStore::delete(OrderEditSwitch::SETTING, OrderEditSwitch::SCOPE);
    }

    #[Given('editing placed orders is enabled')]
    public function editingPlacedOrdersIsEnabled(): void
    {
        SettingsStore::set(OrderEditSwitch::SETTING, true, SettingsStore::TYPE_BOOLEAN, OrderEditSwitch::SCOPE);
    }

    #[Given('editing placed orders is disabled')]
    public function editingPlacedOrdersIsDisabled(): void
    {
        SettingsStore::set(OrderEditSwitch::SETTING, false, SettingsStore::TYPE_BOOLEAN, OrderEditSwitch::SCOPE);
    }
}
