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

namespace CoreShop\Bundle\TestBundle\Service\Messenger;

interface TransportConsumerInterface
{
    /**
     * Handles every message queued on the transports, like a worker; a failing handler fails the call (the message
     * is rejected).
     *
     * @param list<string> $transports
     *
     * @return int the number of messages handled
     */
    public function consume(array $transports): int;

    /**
     * Drops every message queued on the transports without handling it (messages of earlier scenarios).
     *
     * @param list<string> $transports
     */
    public function discard(array $transports): int;
}
