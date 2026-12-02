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

namespace CoreShop\Bundle\TestBundle\Service\Mail;

use Pimcore\Event\Model\MailEvent;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

/**
 * Listens to the mailer ({@see MessageEvent}, dispatched by every transport, also by `null://`) and writes each
 * mail into a file of the cache directory: the web server and the Behat process of a lane share it, so a scenario
 * sees the mails of both. Queued messages are recorded once, when the transport sends them.
 */
final class MailRecorder implements MailRecorderInterface
{
    public function __construct(
        private string $directory,
    ) {
    }

    /**
     * Pimcore redirects every mail to the debug addresses of the system settings while the kernel runs in debug mode
     * (the Behat process does): the scenarios check the real recipients, like a worker without debug sends them.
     */
    public function keepRecipients(MailEvent $event): void
    {
        $event->getMail()->setIgnoreDebugMode(true);
    }

    public function onMessage(MessageEvent $event): void
    {
        if ($event->isQueued()) {
            return;
        }

        $message = $event->getMessage();

        if (!$message instanceof Email) {
            return;
        }

        $addresses = static fn (array $list): array => array_values(array_map(
            static fn (Address $address): string => $address->getAddress(),
            $list,
        ));

        $attachments = [];
        foreach ($message->getAttachments() as $attachment) {
            if ($attachment instanceof DataPart) {
                $attachments[] = [
                    'filename' => (string) $attachment->getFilename(),
                    'contentType' => $attachment->getContentType(),
                ];
            }
        }

        $mail = new RecordedMail(
            $addresses($message->getFrom()),
            $addresses($message->getTo()),
            $addresses($message->getCc()),
            $addresses($message->getBcc()),
            $addresses($message->getReplyTo()),
            (string) $message->getSubject(),
            $this->body($message->getHtmlBody()),
            $this->body($message->getTextBody()),
            $attachments,
        );

        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0777, true);
        }

        file_put_contents(
            sprintf('%s/%s-%s.mail', $this->directory, str_pad((string) hrtime(true), 20, '0', \STR_PAD_LEFT), uniqid()),
            json_encode($mail->toArray(), \JSON_THROW_ON_ERROR),
        );
    }

    public function getMails(): array
    {
        if (!is_dir($this->directory)) {
            return [];
        }

        $files = glob($this->directory . '/*.mail') ?: [];
        sort($files);

        $mails = [];
        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true);

            if (is_array($data)) {
                $mails[] = RecordedMail::fromArray($data);
            }
        }

        return $mails;
    }

    public function clear(): void
    {
        if (is_dir($this->directory)) {
            (new Filesystem())->remove(glob($this->directory . '/*.mail') ?: []);
        }
    }

    /**
     * @param resource|string|null $body
     */
    private function body(mixed $body): string
    {
        if (is_resource($body)) {
            $content = stream_get_contents($body);
            @rewind($body);

            return (string) $content;
        }

        return (string) $body;
    }
}
