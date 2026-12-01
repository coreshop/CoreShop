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
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Notification\Messenger\NotificationMessage;
use Doctrine\DBAL\Connection;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\BusNameStamp;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Stamp\SentToFailureTransportStamp;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

/**
 * Messages in the doctrine transports of the CoreShop notifications: waiting in the queue
 * `coreshop_notification`, or failed and moved to its failure transport
 * `coreshop_notification_failed`, the way the worker leaves them. No worker runs in the tests,
 * so the messages stay where the steps put them.
 */
final class MessengerContext implements Context
{
    public const RECEIVER = 'coreshop_notification';

    private const BUS = 'coreshop.bus';

    private int $resourceId = 100;

    public function __construct(
        private Connection $connection,
        private SenderInterface $notificationTransport,
        private SenderInterface $notificationFailureTransport,
    ) {
    }

    /**
     * The doctrine transports share one table that no purger knows: messages of other scenarios
     * (and of everything Pimcore queues) would stay in it.
     */
    #[BeforeScenario]
    public function purgeMessages(): void
    {
        if ($this->connection->createSchemaManager()->tablesExist(['messenger_messages'])) {
            $this->connection->executeStatement('DELETE FROM messenger_messages');
        }
    }

    #[Given('/^there is a notification message for ("[^"]+") waiting in the messenger$/')]
    public function thereIsAWaitingNotificationMessage(string $recipient): void
    {
        $this->notificationTransport->send(new Envelope($this->createMessage($recipient), [
            new BusNameStamp(self::BUS),
        ]));
    }

    #[Given('/^a notification message for ("[^"]+") has failed with ("[^"]+")$/')]
    public function aNotificationMessageHasFailed(string $recipient, string $error): void
    {
        $this->notificationFailureTransport->send(new Envelope($this->createMessage($recipient), [
            new BusNameStamp(self::BUS),
            new SentToFailureTransportStamp(self::RECEIVER),
            new RedeliveryStamp(5),
            new ErrorDetailsStamp(\RuntimeException::class, 0, trim($error, '"')),
        ]));
    }

    private function createMessage(string $recipient): NotificationMessage
    {
        return new NotificationMessage(
            'order',
            OrderInterface::class,
            ++$this->resourceId,
            ['recipient' => trim($recipient, '"')],
        );
    }
}
