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

use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Core\Model\PaymentInterface;
use Symfony\Component\Workflow\Event\Event;
use Webmozart\Assert\Assert;

final class PaymentWorkflowListener extends AbstractNotificationRuleListener
{
    public function applyPaymentWorkflowTransitionCompleted(Event $event): void
    {
        $subject = $event->getSubject();

        /**
         * @var PaymentInterface $subject
         */
        Assert::isInstanceOf($subject, PaymentInterface::class);

        $order = $subject->getOrder();

        if (!$order instanceof OrderInterface) {
            return;
        }

        $this->rulesProcessor->applyRules('payment', $subject, array_merge($this->orderParameters($order), [
            'states' => $this->states($subject),
            'order_id' => $order->getId(),
            'paymentState' => $subject->getState(),
            'transition' => $event->getTransition()?->getName(),
            'workflow' => $event->getWorkflowName(),
            'fromState' => $event->getMarking()->getPlaces(),
            'toState' => $event->getTransition()?->getTos(),
        ]));
    }
}
