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

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class MessengerElement extends Element implements MessengerElementInterface
{
    use StudioInteractionTrait;

    private const PANEL = 'messenger';

    private const PREFIX = 'coreshop-messenger-';

    /**
     * Tab => the request that loads its messages.
     */
    private const LIST_REQUESTS = [
        'pending' => '/coreshop/messenger/list/',
        'failed' => '/coreshop/messenger/list-failed/',
    ];

    private const TIMEOUT = 20;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private PanelElementInterface $panel,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function waitTillLoaded(): void
    {
        $this->watchRequests();

        $this->waitUntil(
            fn (): bool => 'false' === $this->waitForVisible('css', $this->testId(self::PREFIX . 'chart'), $this->getRoot(), self::TIMEOUT)->getAttribute('data-coreshop-loading'),
            'The queues of the messenger did not load',
            self::TIMEOUT,
        );
    }

    public function getQueues(): array
    {
        $this->waitTillLoaded();

        $queues = [];

        foreach ($this->getRoot()->findAll('css', $this->testId(self::PREFIX . 'queue')) as $bar) {
            $count = (string) $bar->getAttribute('data-coreshop-count');
            $queues[(string) $bar->getAttribute('data-coreshop-receiver')] = '' === $count ? null : (int) $count;
        }

        return $queues;
    }

    public function getTotal(): int
    {
        $this->waitTillLoaded();

        return (int) trim($this->waitForVisible('css', $this->testId(self::PREFIX . 'total'), $this->getRoot())->getText());
    }

    public function reload(): void
    {
        $this->waitTillLoaded();

        $requests = $this->countRequests('/coreshop/messenger/count');

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(self::PREFIX . 'reload'), $this->getRoot(), self::TIMEOUT)->click(),
            fn (): bool => $this->countRequests('/coreshop/messenger/count') > $requests,
            'Reloading the messenger did not ask for the queues',
            self::TIMEOUT,
        );

        $this->waitUntil(
            fn (): bool => $this->countRequests('/coreshop/messenger/count', true) > $requests,
            'The queues did not reload',
            self::TIMEOUT,
        );

        $this->waitTillLoaded();
    }

    public function clickQueue(string $receiver): void
    {
        $this->waitTillLoaded();

        $bar = $this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-receiver=%s]', $this->testId(self::PREFIX . 'queue'), json_encode($receiver)),
            $this->getRoot(),
            self::TIMEOUT,
        );

        $this->interactUntil(
            fn () => $bar->click(),
            fn (): bool => $this->form->isTabOpen('pending', $this->getRoot()) && $receiver === $this->getSelectedReceiver(),
            sprintf('Clicking the queue "%s" did not show its messages', $receiver),
            self::TIMEOUT,
        );

        $this->waitForMessages();
    }

    public function showMessages(string $tab, string $receiver): void
    {
        $this->waitTillLoaded();
        $this->form->openTab($tab, $this->getRoot());

        if ($receiver !== $this->getSelectedReceiver()) {
            $this->form->select('receiver', $receiver, $this->getPane());
        }

        $this->waitForMessages();
    }

    public function getReceivers(): array
    {
        return $this->form->getOptions('receiver', $this->getPane());
    }

    public function getSelectedReceiver(): string
    {
        return $this->form->getValue('receiver', $this->getPane());
    }

    public function getMessages(): array
    {
        $this->waitForMessages();

        /** @var list<array<string, string>> $rows */
        $rows = $this->executeOn(
            $this->getPane(),
            <<<'JS'
                return Array.from(arguments[0].querySelectorAll('[data-testid="coreshop-messenger-message"]')).map(
                    (row) => Object.fromEntries(Array.from(row.querySelectorAll('td[data-coreshop-column]')).map(
                        (cell) => [cell.getAttribute('data-coreshop-column'), cell.innerText.replace(/\s+/g, ' ').trim()],
                    )),
                );
                JS,
        );

        return $rows;
    }

    public function reloadMessages(): void
    {
        $tab = $this->getOpenTab();
        $requests = $this->countRequests(self::LIST_REQUESTS[$tab]);

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(self::PREFIX . 'messages-reload'), $this->getPane(), self::TIMEOUT)->click(),
            fn (): bool => $this->countRequests(self::LIST_REQUESTS[$tab]) > $requests,
            'Reloading did not ask for the messages',
            self::TIMEOUT,
        );

        $this->waitForMessages();
    }

    public function showDetails(int $row): string
    {
        return $this->openDialog($row, 'message-info', 'message-details');
    }

    public function showError(int $row): string
    {
        return $this->openDialog($row, 'message-error', 'error-details');
    }

    public function closeDialog(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'message-close'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $this->testId(self::PREFIX . 'message-close'), null, self::TIMEOUT);
    }

    public function deleteMessage(int $row): void
    {
        $this->confirmAction($row, 'delete', '/coreshop/messenger/delete/');
    }

    public function retryMessage(int $row): void
    {
        $this->confirmAction($row, 'retry', '/coreshop/messenger/retry/');
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    private function confirmAction(int $row, string $action, string $request): void
    {
        $tab = $this->getOpenTab();
        $actions = $this->countRequests($request);
        $lists = $this->countRequests(self::LIST_REQUESTS[$tab], true);

        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'message-' . $action), $this->getRow($row), self::TIMEOUT));

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(sprintf('%smessage-%s-confirm', self::PREFIX, $action)), null, self::TIMEOUT)->click(),
            fn (): bool => $this->countRequests($request) > $actions,
            sprintf('Confirming "%s" did not send it', $action),
            self::TIMEOUT,
        );

        // The list is loaded again once the action has been answered.
        $this->waitUntil(
            fn (): bool => $this->countRequests(self::LIST_REQUESTS[$tab], true) > $lists || [] !== $this->getErrors(),
            sprintf('The messages did not reload after "%s"', $action),
            self::TIMEOUT,
        );

        $errors = $this->getErrors();

        if ([] !== $errors) {
            throw new \RuntimeException(sprintf('"%s" failed: "%s".', $action, implode('", "', $errors)));
        }

        $this->waitForMessages();
    }

    private function openDialog(int $row, string $button, string $dialog): string
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . $button), $this->getRow($row), self::TIMEOUT));

        return trim((string) preg_replace('/\s+/', ' ', $this->waitForVisible('css', $this->testId(self::PREFIX . $dialog), null, self::TIMEOUT)->getText()));
    }

    private function getRow(int $row): NodeElement
    {
        $this->waitForMessages();

        $rows = array_values(array_filter(
            $this->getPane()->findAll('css', $this->testId(self::PREFIX . 'message')),
            static fn (NodeElement $element): bool => $element->isVisible(),
        ));

        if (!isset($rows[$row - 1])) {
            throw new \RuntimeException(sprintf('There is no message %d, the list has %d.', $row, count($rows)));
        }

        return $rows[$row - 1];
    }

    /**
     * Waits until the list of the open tab is not loading any more.
     */
    private function waitForMessages(): void
    {
        $tab = $this->getOpenTab();

        $this->waitUntil(
            fn (): bool => $this->countRequests(self::LIST_REQUESTS[$tab]) === $this->countRequests(self::LIST_REQUESTS[$tab], true) &&
                !$this->hasVisible('css', '.ant-spin-spinning', $this->getPane()),
            'The messages did not load',
            self::TIMEOUT,
        );
    }

    private function getOpenTab(): string
    {
        foreach (array_keys(self::LIST_REQUESTS) as $tab) {
            if ($this->form->isTabOpen($tab, $this->getRoot())) {
                return $tab;
            }
        }

        throw new \RuntimeException('Neither the pending nor the failed messages are open.');
    }

    private function getRoot(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId('coreshop-messenger'), $this->panel->getWidget(self::PANEL), self::TIMEOUT);
    }

    private function getPane(): NodeElement
    {
        return $this->waitForVisible('css', '.ant-tabs-tabpane-active', $this->getRoot(), self::TIMEOUT);
    }
}
