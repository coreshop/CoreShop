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

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Doctrine\DBAL\Connection;
use Webmozart\Assert\Assert;

/**
 * What the doctrine transports hold: the messages of a queue that have not been handled yet.
 */
final class MessengerContext implements Context
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Then('/^the queue ("[^"]+") should hold (\d+) messages?$/')]
    public function theQueueShouldHoldMessages(string $queue, int $count): void
    {
        $queue = trim($queue, '"');

        Assert::same(
            (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM messenger_messages WHERE queue_name = ? AND delivered_at IS NULL',
                [$queue],
            ),
            $count,
            sprintf('The queue "%s" holds %%s messages.', $queue),
        );
    }

    #[Then('/^the queue ("[^"]+") should hold no messages$/')]
    public function theQueueShouldHoldNoMessages(string $queue): void
    {
        $this->theQueueShouldHoldMessages($queue, 0);
    }
}
