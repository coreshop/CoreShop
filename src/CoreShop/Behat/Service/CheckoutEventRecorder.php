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

namespace CoreShop\Behat\Service;

use CoreShop\Component\Order\CheckoutEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Writes the name of every "do" event of the checkout (placing the order) that the web server dispatches into a
 * file of the cache directory, which the Behat process of the same lane shares: a scenario can assert that an
 * order dispatched each of them exactly once.
 */
final class CheckoutEventRecorder implements EventSubscriberInterface
{
    private const FILE = 'events.log';

    public function __construct(
        private string $directory,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutEvents::CHECKOUT_DO_PRE => ['record', -1024],
            CheckoutEvents::CHECKOUT_PAYMENT_PRE => ['record', -1024],
            CheckoutEvents::CHECKOUT_DO_POST => ['record', -1024],
        ];
    }

    public function record(Event $event, string $eventName): void
    {
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0777, true);
        }

        file_put_contents($this->directory . '/' . self::FILE, $eventName . "\n", \FILE_APPEND | \LOCK_EX);
    }

    /**
     * @return list<string>
     */
    public function getRecorded(): array
    {
        $file = $this->directory . '/' . self::FILE;

        if (!is_file($file)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', (array) file($file))));
    }

    public function clear(): void
    {
        @unlink($this->directory . '/' . self::FILE);
    }
}
