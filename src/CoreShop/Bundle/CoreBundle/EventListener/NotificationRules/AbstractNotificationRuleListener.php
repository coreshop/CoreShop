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

namespace CoreShop\Bundle\CoreBundle\EventListener\NotificationRules;

use CoreShop\Component\Core\Context\ShopperContextInterface;
use CoreShop\Component\Notification\Processor\RulesProcessorInterface;
use CoreShop\Component\Order\Model\OrderInterface;

abstract class AbstractNotificationRuleListener
{
    public function __construct(
        protected RulesProcessorInterface $rulesProcessor,
        protected ShopperContextInterface $shopperContext,
    ) {
    }

    /**
     * What the mail actions need of the order a notification is about, also for notifications of its payments,
     * invoices and shipments: the language of the order (`_locale`, the mail document of that language), its customer
     * as `recipient` (with first and last name), the store (`store_id`, store mail actions) and the order number.
     *
     * @return array<string, mixed>
     */
    protected function orderParameters(OrderInterface $order): array
    {
        $parameters = [
            '_locale' => $order->getLocaleCode(),
            'store_id' => $order->getStore()?->getId(),
            'orderNumber' => $order->getOrderNumber(),
        ];

        $customer = $order->getCustomer();

        if (null !== $customer) {
            $parameters['recipient'] = $customer->getEmail();
            $parameters['firstname'] = $customer->getFirstname();
            $parameters['lastname'] = $customer->getLastname();
        }

        return $parameters;
    }
}
