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

use Psr\Container\ContainerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;

/**
 * Does in the Behat process what a `messenger:consume` worker does in production: handles the messages queued on
 * asynchronous transports (by the web server or by the scenario itself) until the transports are empty. Scenarios use
 * it where the effect of a queued message matters (the mails of CoreShop's notification rules, for example) instead
 * of switching the transport to `sync://`, so the handlers run like in production: outside of the request.
 */
final class TransportConsumer implements TransportConsumerInterface
{
    public function __construct(
        private ?ContainerInterface $receivers,
        private ?MessageBusInterface $bus,
    ) {
    }

    public function consume(array $transports): int
    {
        $handled = 0;

        foreach ($transports as $name) {
            $receiver = $this->receiver($name);

            // A handler may queue further messages (on this or an earlier transport): go on until all are empty.
            while ([] !== $envelopes = $this->fetch($receiver)) {
                foreach ($envelopes as $envelope) {
                    try {
                        $this->bus()->dispatch($envelope->with(new ReceivedStamp($name), new ConsumedByWorkerStamp()));
                    } catch (\Throwable $exception) {
                        $receiver->reject($envelope);

                        throw new \RuntimeException(sprintf('The message %s of the transport "%s" failed: %s', $envelope->getMessage()::class, $name, $exception->getMessage()), 0, $exception);
                    }

                    $receiver->ack($envelope);
                    ++$handled;
                }
            }
        }

        return $handled;
    }

    public function discard(array $transports): int
    {
        $discarded = 0;

        foreach ($transports as $name) {
            $receiver = $this->receiver($name);

            while ([] !== $envelopes = $this->fetch($receiver)) {
                foreach ($envelopes as $envelope) {
                    $receiver->reject($envelope);
                    ++$discarded;
                }
            }
        }

        return $discarded;
    }

    /**
     * @return list<\Symfony\Component\Messenger\Envelope>
     */
    private function fetch(ReceiverInterface $receiver): array
    {
        $envelopes = $receiver->get();

        return is_array($envelopes) ? array_values($envelopes) : iterator_to_array($envelopes, false);
    }

    private function receiver(string $name): ReceiverInterface
    {
        if (null === $this->receivers || !$this->receivers->has($name)) {
            throw new \InvalidArgumentException(sprintf('There is no messenger transport "%s" to consume.', $name));
        }

        $receiver = $this->receivers->get($name);

        if (!$receiver instanceof ReceiverInterface) {
            throw new \InvalidArgumentException(sprintf('The messenger transport "%s" cannot be consumed.', $name));
        }

        return $receiver;
    }

    private function bus(): MessageBusInterface
    {
        return $this->bus ?? throw new \LogicException('The application has no messenger bus.');
    }
}
