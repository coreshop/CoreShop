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

namespace CoreShop\Behat\Element\Studio;

/**
 * The CoreShop messenger panel (widget `coreshop-messenger-widget`): a bar per queue (receiver)
 * with the number of its messages, and the tabs "pending" and "failed" that list the messages
 * of the receiver chosen in their select. Messages are addressed by their row in the list of the
 * open tab, starting at 1.
 */
interface MessengerElementInterface
{
    public function waitTillLoaded(): void;

    /**
     * @return array<string, ?int> receiver => number of messages (null when the transport cannot
     *                             count them)
     */
    public function getQueues(): array;

    public function getTotal(): int;

    /**
     * The "Reload" button above the queues.
     */
    public function reload(): void;

    /**
     * Clicks the bar of a queue: shows its pending messages.
     */
    public function clickQueue(string $receiver): void;

    /**
     * Opens the tab ("pending" or "failed") and chooses the receiver in its select.
     */
    public function showMessages(string $tab, string $receiver): void;

    /**
     * @return list<string> the receivers the select of the open tab offers
     */
    public function getReceivers(): array;

    public function getSelectedReceiver(): string;

    /**
     * @return list<array<string, string>> the messages of the open tab, column key (`id`,
     *                                     `class`, `failed_at`, `error`) => text
     */
    public function getMessages(): array;

    /**
     * The "Reload" button of the open tab.
     */
    public function reloadMessages(): void;

    /**
     * Opens the details dialog of a message and returns its text.
     */
    public function showDetails(int $row): string;

    /**
     * Opens the error dialog of a failed message and returns its text.
     */
    public function showError(int $row): string;

    public function closeDialog(): void;

    public function deleteMessage(int $row): void;

    public function retryMessage(int $row): void;

    /**
     * @return list<string>
     */
    public function getErrors(): array;
}
