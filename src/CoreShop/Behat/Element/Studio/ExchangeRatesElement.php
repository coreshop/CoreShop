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

class ExchangeRatesElement extends Element implements ExchangeRatesElementInterface
{
    use StudioInteractionTrait;

    private const PANEL = 'exchange rates';

    private const ROW = 'coreshop-exchange-rate-row';

    private const EXPECTATION_TIMEOUT = 15;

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

    public function startRate(string $from, string $to, string $rate): void
    {
        $widget = $this->getWidget();

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-exchange-rate-add'), $widget));

        $row = $this->getEditedRow();

        if ('' !== $from) {
            $this->form->select('fromCurrency', $from, $row);
        }

        if ('' !== $to) {
            $this->form->select('toCurrency', $to, $row);
        }

        if ('' !== $rate) {
            $this->form->setValue('exchangeRate', $rate, $row);
        }
    }

    public function confirmRate(): bool
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-exchange-rate-save'), $this->getEditedRow()));

        // Either the table reloads without a row in edit mode, or a message says why not.
        $saved = false;

        $this->waitUntil(
            function () use (&$saved): bool {
                $saved = !$this->hasVisible('css', $this->testId('coreshop-exchange-rate-save'), $this->getWidget());

                return $saved || [] !== $this->visibleErrors();
            },
            'The exchange rate has neither been saved nor rejected',
        );

        if ($saved) {
            $this->waitForTable();
        }

        return $saved;
    }

    public function hasRate(string $from, string $to, ?bool $expected = null): bool
    {
        if (null === $expected) {
            return null !== $this->findRow($from, $to);
        }

        try {
            $this->waitUntil(
                fn (): bool => $expected === (null !== $this->findRow($from, $to)),
                'The table did not change',
                self::EXPECTATION_TIMEOUT,
            );
        } catch (\RuntimeException) {
            return !$expected;
        }

        return $expected;
    }

    public function getRate(string $from, string $to): string
    {
        return $this->form->getValue('exchangeRate', $this->getRow($from, $to));
    }

    public function changeRate(string $from, string $to, string $rate): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-exchange-rate-edit'), $this->getRow($from, $to)));

        $this->form->setValue('exchangeRate', $rate, $this->getEditedRow());
    }

    public function deleteRate(string $from, string $to): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-exchange-rate-delete'), $this->getRow($from, $to)));
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-exchange-rate-delete-confirm')));

        $errors = [];

        $this->waitUntil(
            function () use ($from, $to, &$errors): bool {
                $errors = $this->visibleErrors();

                return [] !== $errors || null === $this->findRow($from, $to);
            },
            sprintf('The exchange rate from "%s" to "%s" did not disappear after deleting it', $from, $to),
        );

        if ([] !== $errors) {
            throw new \RuntimeException(sprintf('Deleting the exchange rate failed: "%s".', implode('", "', $errors)));
        }
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    private function getWidget(): NodeElement
    {
        return $this->panel->getWidget(self::PANEL);
    }

    /**
     * The row in edit mode is the one that shows the confirm button.
     */
    private function getEditedRow(): NodeElement
    {
        return $this->waitForVisible(
            'xpath',
            sprintf('.//*[@data-testid="%s"][.//*[@data-testid="coreshop-exchange-rate-save"]]', self::ROW),
            $this->getWidget(),
        );
    }

    private function getRow(string $from, string $to): NodeElement
    {
        $row = null;

        $this->waitUntil(
            function () use ($from, $to, &$row): bool {
                $row = $this->findRow($from, $to);

                return null !== $row;
            },
            sprintf('The exchange rates panel does not list a rate from "%s" to "%s"', $from, $to),
            self::EXPECTATION_TIMEOUT,
        );

        /** @var NodeElement $row */
        return $row;
    }

    private function findRow(string $from, string $to): ?NodeElement
    {
        $this->waitForTable();

        foreach ($this->getWidget()->findAll('css', $this->testId(self::ROW)) as $row) {
            if (!$row->isVisible() || null !== $row->find('css', $this->testId('coreshop-exchange-rate-save'))) {
                continue;
            }

            if ($from === $this->form->getValue('fromCurrency', $row) && $to === $this->form->getValue('toCurrency', $row)) {
                return $row;
            }
        }

        return null;
    }

    private function waitForTable(): void
    {
        $widget = $this->getWidget();

        $this->waitForVisible('css', $this->testId('coreshop-exchange-rate-add'), $widget);
        $this->waitUntilGone('css', '.ant-spin-spinning', $widget);
    }
}
