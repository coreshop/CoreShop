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
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class CompanyAssignmentElement extends Element implements CompanyAssignmentElementInterface
{
    use StudioInteractionTrait;

    private const PANEL = 'coreshop-company-assignment';

    private const TIMEOUT = 30;

    public function getPanel(): NodeElement
    {
        $selector = $this->testId(self::PANEL) . ':not([data-coreshop-step="loading"])';

        return $this->waitForVisible('css', $selector, null, self::TIMEOUT);
    }

    public function getStep(): string
    {
        return (string) $this->getPanel()->getAttribute('data-coreshop-step');
    }

    public function submit(): array
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PANEL . '-submit') . ':not([disabled])', $this->getPanel(), self::TIMEOUT));

        $messages = [];

        $this->waitUntil(
            function () use (&$messages): bool {
                $messages = $this->getMessages();

                return 'form' !== $this->getStep() || [] !== $messages;
            },
            'Submitting the company assignment had no visible outcome',
            self::TIMEOUT,
        );

        return $messages;
    }

    public function getPossibleDuplicates(): array
    {
        $table = $this->findVisible('css', $this->testId(self::PANEL . '-duplicates'), $this->getPanel());

        if (null === $table) {
            return [];
        }

        $names = [];

        // Columns: id, name, path.
        foreach ($table->findAll('css', 'tbody tr.ant-table-row') as $row) {
            $cell = $row->find('xpath', './td[2]');
            $names[] = null === $cell ? '' : trim($cell->getText());
        }

        return $names;
    }

    /**
     * @return list<string>
     */
    private function getMessages(): array
    {
        $messages = [];

        foreach ($this->getDocument()->findAll('css', '.ant-message-notice') as $message) {
            try {
                if ($message->isVisible()) {
                    $messages[] = trim((string) preg_replace('/\s+/', ' ', $message->getText()));
                }
            } catch (\Throwable) {
            }
        }

        return $messages;
    }
}
