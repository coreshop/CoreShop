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
use CoreShop\Bundle\TestBundle\Element\Studio\EntityManagerElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class VoucherCodesElement extends Element implements VoucherCodesElementInterface
{
    use StudioInteractionTrait;

    private const TAB = 'voucher-codes';

    private const PREFIX = 'coreshop-voucher-code-';

    private const TIMEOUT = 20;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private EntityManagerElementInterface $entityManager,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function open(): void
    {
        $this->getPanel();
    }

    public function createCode(string $code): bool
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'create'), $this->getPanel(), self::TIMEOUT));

        $dialog = $this->waitForVisible('css', $this->testId(self::PREFIX . 'create-form'), null, self::TIMEOUT);

        if ('' !== $code) {
            $this->form->setValue('code', $code, $dialog);
        }

        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'create-confirm'), null, self::TIMEOUT));

        // Either the dialog closes, or a message or the field says why not.
        $created = false;

        $this->waitUntil(
            function () use (&$created): bool {
                $created = !$this->hasVisible('css', $this->testId(self::PREFIX . 'create-form'));

                return $created || [] !== $this->getErrors();
            },
            'The voucher code has neither been created nor rejected',
            self::TIMEOUT,
        );

        if ($created) {
            $this->waitForTable();
        }

        return $created;
    }

    public function generateCodes(int $amount, int $length, array $options = []): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'generate'), $this->getPanel(), self::TIMEOUT));

        $dialog = $this->waitForVisible('css', $this->testId(self::PREFIX . 'generate-form'), null, self::TIMEOUT);

        $this->form->setValue('amount', (string) $amount, $dialog);
        $this->form->setValue('length', (string) $length, $dialog);

        foreach ($options as $field => $value) {
            $this->form->fill($field, $value, $dialog);
        }

        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'generate-confirm'), null, self::TIMEOUT));

        $errors = [];

        $this->waitUntil(
            function () use (&$errors): bool {
                $errors = $this->getErrors();

                return [] !== $errors || !$this->hasVisible('css', $this->testId(self::PREFIX . 'generate-form'));
            },
            'The voucher codes have neither been generated nor rejected',
            self::TIMEOUT,
        );

        if ([] !== $errors) {
            throw new \RuntimeException(sprintf('Generating voucher codes failed: "%s".', implode('", "', $errors)));
        }

        $this->waitForTable();
    }

    public function getCodes(): array
    {
        $codes = [];

        foreach ($this->waitForTable()->findAll('css', $this->testId(self::PREFIX . 'row')) as $row) {
            $codes[] = (string) $row->getAttribute('data-coreshop-code');
        }

        return $codes;
    }

    public function hasCode(string $code, ?bool $expected = null): bool
    {
        if (null === $expected) {
            return in_array($code, $this->getCodes(), true);
        }

        try {
            $this->waitUntil(
                fn (): bool => $expected === in_array($code, $this->getCodes(), true),
                'The list of voucher codes did not change',
                self::TIMEOUT,
            );
        } catch (\RuntimeException) {
            return !$expected;
        }

        return $expected;
    }

    public function deleteCode(string $code): void
    {
        $row = $this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-code="%s"]', $this->testId(self::PREFIX . 'row'), $code),
            $this->waitForTable(),
            self::TIMEOUT,
        );

        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'delete'), $row, self::TIMEOUT));
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . 'delete-confirm'), null, self::TIMEOUT));

        $errors = [];

        $this->waitUntil(
            function () use ($code, &$errors): bool {
                $errors = $this->getErrors();

                return [] !== $errors || !in_array($code, $this->getCodes(), true);
            },
            sprintf('The voucher code "%s" did not disappear after deleting it', $code),
            self::TIMEOUT,
        );

        if ([] !== $errors) {
            throw new \RuntimeException(sprintf('Deleting the voucher code "%s" failed: "%s".', $code, implode('", "', $errors)));
        }
    }

    public function canExport(): bool
    {
        return !$this->waitForVisible('css', $this->testId(self::PREFIX . 'export'), $this->getPanel(), self::TIMEOUT)->hasAttribute('disabled');
    }

    /**
     * The button opens the export in a new window, which a headless browser turns into a
     * download nobody can look at. The window is kept from opening and the address it would
     * have loaded is fetched instead, with the session of the user.
     */
    public function export(): string
    {
        $button = $this->waitForVisible('css', $this->testId(self::PREFIX . 'export'), $this->getPanel(), self::TIMEOUT);

        $this->getWebDriver()->executeScript(
            'window.__coreshopOpened = []; window.__coreshopOpen = window.open; window.open = function (url) { window.__coreshopOpened.push(String(url)); return null; };',
        );

        try {
            $this->clickWhenReady($button);

            $url = null;

            $this->waitUntil(
                function () use (&$url): bool {
                    $url = $this->getWebDriver()->executeScript('return window.__coreshopOpened[0] ?? null;');

                    return is_string($url);
                },
                'The export did not open anything',
                self::TIMEOUT,
            );
        } finally {
            $this->getWebDriver()->executeScript('window.open = window.__coreshopOpen;');
        }

        $response = $this->getWebDriver()->executeAsyncScript(
            'const done = arguments[arguments.length - 1]; fetch(arguments[0], {credentials: "same-origin"}).then(async (r) => done({status: r.status, body: await r.text()})).catch((e) => done({status: 0, body: String(e)}));',
            [$url],
        );

        if (200 !== (int) $response['status']) {
            throw new \RuntimeException(sprintf('The export "%s" answered with status %d: %s', $url, (int) $response['status'], substr((string) $response['body'], 0, 300)));
        }

        return (string) $response['body'];
    }

    public function getErrors(): array
    {
        $errors = $this->visibleErrors();

        foreach ($this->getDocument()->findAll('css', '.ant-modal-wrap .ant-form-item-explain-error') as $error) {
            if ($error->isVisible()) {
                $errors[] = trim($error->getText());
            }
        }

        return $errors;
    }

    private function getPanel(): NodeElement
    {
        $pane = $this->form->openTab(self::TAB, $this->entityManager->getDetail());

        return $this->waitForVisible('css', $this->testId('coreshop-voucher-codes'), $pane, self::TIMEOUT);
    }

    private function waitForTable(): NodeElement
    {
        $panel = $this->getPanel();

        $this->waitUntilGone('css', '.ant-spin-spinning', $panel, self::TIMEOUT);

        return $panel;
    }
}
