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

use Symfony\Component\EventDispatcher\GenericEvent;

final class OrderUpdateListener extends AbstractNotificationRuleListener
{
    public function applyOrderUpdateNotification(GenericEvent $event): void
    {
        $order = $event->getSubject();

        if (!$order instanceof \CoreShop\Component\Order\Model\OrderInterface) {
            return;
        }

        $this->rulesProcessor->applyRules($order->getSaleState(), $order, array_merge($this->orderParameters($order), [
            'states' => $this->states($order),
            'quoteNumber' => $order->getQuoteNumber(),
            'backend_updated' => true,
        ]));
    }
}
