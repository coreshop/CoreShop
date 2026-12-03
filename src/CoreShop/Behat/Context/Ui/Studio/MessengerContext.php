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

namespace CoreShop\Behat\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\MessengerElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the CoreShop messenger panel, see {@see MessengerElementInterface}. Open it with
 * `When I open the CoreShop messenger panel`. Queues (receivers) are addressed by their name
 * (`coreshop_notification`), messages by their row in the open list ("message 1").
 */
final class MessengerContext implements Context
{
    use StepArgumentTrait;

    private ?string $dialog = null;

    public function __construct(
        private MessengerElementInterface $messenger,
    ) {
    }

    #[Then('/^the messenger should show the queue ("[^"]+") with (\d+) messages?$/')]
    public function theMessengerShouldShowTheQueue(string $receiver, int $count): void
    {
        $receiver = $this->unquote($receiver);
        $queues = $this->messenger->getQueues();

        Assert::keyExists($queues, $receiver, sprintf('The messenger shows no queue "%s", it shows "%s".', $receiver, implode('", "', array_keys($queues))));
        Assert::same($queues[$receiver], $count, sprintf('The queue "%s" shows %%s messages.', $receiver));
    }

    #[Then('/^the messenger should show the queues ("[^"]+")$/')]
    public function theMessengerShouldShowTheQueues(string $receivers): void
    {
        $queues = array_keys($this->messenger->getQueues());

        foreach (array_map('trim', explode(',', $this->unquote($receivers))) as $receiver) {
            Assert::inArray($receiver, $queues, sprintf('The messenger shows no queue "%%s", it shows "%s".', implode('", "', $queues)));
        }
    }

    #[Then('/^the messenger should count (\d+) messages? in total$/')]
    public function theMessengerShouldCountMessages(int $count): void
    {
        Assert::same($this->messenger->getTotal(), $count);
    }

    #[When('I reload the messenger')]
    public function iReloadTheMessenger(): void
    {
        $this->messenger->reload();
    }

    #[When('/^I click the queue ("[^"]+") in the messenger$/')]
    public function iClickTheQueue(string $receiver): void
    {
        $this->messenger->clickQueue($this->unquote($receiver));
    }

    #[When('/^I show the ((?:pending|failed) messages) of ("[^"]+")$/')]
    public function iShowTheMessages(string $tab, string $receiver): void
    {
        $this->messenger->showMessages(explode(' ', $tab)[0], $this->unquote($receiver));
    }

    #[Then('/^the messenger should show the pending messages of ("[^"]+")$/')]
    public function theMessengerShouldShowThePendingMessagesOf(string $receiver): void
    {
        Assert::same($this->messenger->getSelectedReceiver(), $this->unquote($receiver));
    }

    #[Then('/^the messenger should offer the (?:pending|failed) messages of ("[^"]+")$/')]
    public function theMessengerShouldOfferTheMessagesOf(string $receivers): void
    {
        $offered = $this->messenger->getReceivers();

        foreach (array_map('trim', explode(',', $this->unquote($receivers))) as $receiver) {
            Assert::inArray($receiver, $offered, sprintf('The messenger does not offer "%%s", it offers "%s".', implode('", "', $offered)));
        }
    }

    #[When('I reload the messages')]
    public function iReloadTheMessages(): void
    {
        $this->messenger->reloadMessages();
    }

    #[Then('/^the messenger should list (\d+) messages?$/')]
    public function theMessengerShouldListMessages(int $count): void
    {
        Assert::count($this->messenger->getMessages(), $count);
    }

    #[Then('the messenger should list no messages')]
    public function theMessengerShouldListNoMessages(): void
    {
        $this->theMessengerShouldListMessages(0);
    }

    /**
     * Compares the listed columns (`id`, `class`, `failed_at`, `error`) of every message, in
     * the order of the list.
     */
    #[Then('the messenger should list these messages:')]
    public function theMessengerShouldListTheseMessages(TableNode $table): void
    {
        $expected = $table->getHash();
        $actual = array_map(
            static fn (array $row): array => array_intersect_key($row, $expected[0] ?? []),
            $this->messenger->getMessages(),
        );

        Assert::same($actual, $expected, sprintf('The messenger lists: %s', json_encode($actual, \JSON_UNESCAPED_SLASHES)));
    }

    #[When('/^I show the details of message (\d+)$/')]
    public function iShowTheDetailsOfMessage(int $row): void
    {
        $this->dialog = $this->messenger->showDetails($row);
    }

    #[When('/^I show the error of message (\d+)$/')]
    public function iShowTheErrorOfMessage(int $row): void
    {
        $this->dialog = $this->messenger->showError($row);
    }

    #[Then('/^the message dialog should contain ("[^"]+")$/')]
    public function theDialogShouldContain(string $text): void
    {
        Assert::notNull($this->dialog, 'No dialog has been opened.');
        Assert::contains($this->dialog, $this->unquote($text));
    }

    #[When('I close the message dialog')]
    public function iCloseTheMessageDialog(): void
    {
        $this->messenger->closeDialog();
        $this->dialog = null;
    }

    #[When('/^I delete message (\d+)$/')]
    public function iDeleteMessage(int $row): void
    {
        $this->messenger->deleteMessage($row);
    }

    #[When('/^I retry message (\d+)$/')]
    public function iRetryMessage(int $row): void
    {
        $this->messenger->retryMessage($row);
    }
}
