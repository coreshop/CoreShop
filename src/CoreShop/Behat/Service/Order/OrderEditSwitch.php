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

namespace CoreShop\Behat\Service\Order;

use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\OrderEditPossible;
use CoreShop\Component\Order\OrderEditPossibleInterface;
use Pimcore\Model\Tool\SettingsStore;

/**
 * Lets a scenario switch `core_shop_order.allow_order_edit` on or off for the web server and the Behat process
 * at once (`Given editing placed orders is enabled|disabled`, Setup\OrderEditContext): the switch is kept in
 * Pimcore's settings store, which both share through the database. Without a switch the configuration applies.
 */
final class OrderEditSwitch implements OrderEditPossibleInterface
{
    public const SETTING = 'allow_order_edit';

    public const SCOPE = 'coreshop_behat';

    public function __construct(
        private OrderEditPossibleInterface $inner,
    ) {
    }

    public function isOrderEditable(OrderInterface $order): bool
    {
        $setting = SettingsStore::get(self::SETTING, self::SCOPE);

        if (null === $setting) {
            return $this->inner->isOrderEditable($order);
        }

        return (new OrderEditPossible((bool) $setting->getData()))->isOrderEditable($order);
    }
}
