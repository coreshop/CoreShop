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
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;
use Webmozart\Assert\Assert;

class SaleElement extends Element implements SaleElementInterface
{
    use StudioInteractionTrait;

    private const DETAIL = 'coreshop-sale-detail';

    private const TIMEOUT = 30;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private PanelElementInterface $panel,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function getListedKeys(string $panel): array
    {
        // Read in one go: the grid renders its rows anew while it loads, single cells read one
        // after the other can be gone in between.
        $paths = (array) $this->executeOn(
            $this->getListing($panel),
            'return Array.from(arguments[0].querySelectorAll(\'tr[data-testid^="row-"] [data-testid*="-key-fullpath-"]\')).map((cell) => cell.textContent.trim());',
        );

        return array_map(
            static fn (mixed $path): string => (string) substr((string) $path, (int) strrpos((string) $path, '/') + 1),
            array_values($paths),
        );
    }

    public function openFromList(string $panel, string $key): void
    {
        $this->openRow($panel, sprintf(
            './/tr[starts-with(@data-testid, "row-")][.//*[contains(@data-testid, "-key-fullpath-")][substring(normalize-space(.), string-length(normalize-space(.)) - %d) = %s]]',
            strlen('/' . $key) - 1,
            $this->xpathLiteral('/' . $key),
        ), sprintf('"%s"', $key));
    }

    public function openFromListAt(string $panel, int $row): void
    {
        $this->openRow($panel, sprintf('(.//tr[starts-with(@data-testid, "row-")])[%d]', $row), sprintf('in row %d', $row));
    }

    public function filterList(string $panel, string $filter): void
    {
        $widget = $this->panel->getWidget($panel);
        $select = $this->waitForVisible('css', $this->testId('coreshop-grid-filter') . ' .ant-select', $widget, self::TIMEOUT);

        $this->chooseSelectOption($select, $filter);
        $this->waitForListing($panel);
    }

    public function sortList(string $panel, string $column, bool $descending): void
    {
        $wanted = $descending ? 'sort-button--sorting-desc' : 'sort-button--sorting-asc';
        $lastClick = 0.0;

        // The header cells have no test ids: the column is found through the cells of the first
        // row (`cell-0-…-key-{column}-…`). A click cycles through ascending, descending and
        // unsorted and reloads the listing.
        $this->waitUntil(
            function () use ($panel, $column, $wanted, &$lastClick): bool {
                $index = $this->executeOn(
                    $this->getListing($panel),
                    'const cell = arguments[0].querySelector(\'tr[data-testid^="row-"] [data-testid*="-key-\' + arguments[1] + \'-"]\'); return cell ? cell.closest("td, th").cellIndex : null;',
                    $column,
                );

                if (!is_int($index)) {
                    return false;
                }

                $sorter = $this->getListing($panel)->find('xpath', sprintf('(.//thead//tr)[1]/th[%d]//*[%s]', $index + 1, $this->xpathClass('sort-button')));

                if (null === $sorter) {
                    return false;
                }

                if ($sorter->hasClass($wanted)) {
                    return true;
                }

                if (microtime(true) - $lastClick > 1.0) {
                    $lastClick = microtime(true);
                    $sorter->click();
                }

                return false;
            },
            sprintf('The listing could not be sorted by "%s"', $column),
            self::TIMEOUT,
        );

        $this->waitForListing($panel);
    }

    public function openFromListAtWhileReloading(string $panel, int $row): void
    {
        // Sorting reloads the listing, and while it waits for the data the grid shows placeholder
        // rows. The data is held back until the placeholder has been double clicked.
        $grid = '/pimcore-studio/api/data-objects/grid/';

        // The listing has to be loaded and quiet before its data is held back: a request still on
        // its way (e.g. the preset filter applying itself) would be answered with rows of its own,
        // and the id column is found through the cells of the loaded rows.
        $this->panel->waitTillLoaded($panel);
        $index = null;

        // The header cells have no test ids: the column is found through the cells of the first
        // row (see sortList()), and its sorter in the header.
        $this->waitUntil(
            function () use ($panel, $row, &$index): bool {
                $listing = $this->waitForVisible('css', '[data-testid$="-listing"]', $this->panel->getWidget($panel), self::TIMEOUT);
                $index = $this->executeOn(
                    $listing,
                    <<<'JS'
                        const listing = arguments[0];
                        if (listing.querySelector('.ant-skeleton, .ant-spin-spinning')) {
                            return null;
                        }
                        const rows = listing.querySelectorAll('tr[data-testid^="row-"]');
                        const cell = rows.length >= arguments[1] ? rows[0].querySelector('[data-testid*="-key-id-"]') : null;
                        const index = cell ? cell.closest('td, th').cellIndex : null;
                        const header = null === index ? null : listing.querySelector('thead tr').children[index];
                        return header && header.querySelector('.sort-button') ? index : null;
                        JS,
                    $row,
                );

                return is_int($index);
            },
            sprintf('The listing of the %s shows no row %d with an id column', $panel, $row),
            self::TIMEOUT,
        );
        Assert::integer($index);
        $sorter = sprintf('(.//thead//tr)[1]/th[%d]//*[%s]', $index + 1, $this->xpathClass('sort-button'));

        $this->watchRequests();
        $this->holdRequests($grid);

        try {
            // One click: unsorted -> ascending. Clicked like clickWhenReady() would, the header
            // may render anew in between.
            $this->interactUntil(
                fn () => $this->waitForVisible('xpath', $sorter, $this->getListing($panel), self::TIMEOUT)->click(),
                fn (): bool => $this->hasVisible('xpath', sprintf('(.//tr[starts-with(@data-testid, "row-")])[1][.//*[%s]]', $this->xpathClass('ant-skeleton')), $this->panel->getWidget($panel)),
                sprintf('The listing of the %s did not reload', $panel),
                self::TIMEOUT,
                5.0,
            );

            $placeholder = $this->waitForVisible(
                'xpath',
                sprintf('(.//tr[starts-with(@data-testid, "row-")])[%d][.//*[%s]]', $row, $this->xpathClass('ant-skeleton')),
                $this->panel->getWidget($panel),
                self::TIMEOUT,
            );
            $placeholder->doubleClick();
        } finally {
            $this->releaseRequests();
        }

        // Not waitForListing(): a sale opened by the double click would cover the panel. The
        // released request is recorded only now, once it is sent.
        $this->waitUntil(
            fn (): bool => $this->countRequests($grid) > 0 && $this->countRequests($grid) === $this->countRequests($grid, true),
            sprintf('The listing of the %s did not reload', $panel),
            self::TIMEOUT,
        );
    }

    public function getOpenSaleTabs(): array
    {
        /** @var list<string> $titles */
        $titles = (array) $this->getWebDriver()->executeScript(
            'return Array.from(document.querySelectorAll(".flexlayout__tab_button")).map((tab) => tab.textContent.trim());',
        );

        return array_values(array_filter(
            $titles,
            static fn (string $title): bool => 1 === preg_match('/^(?:Order|Quote|Cart) #/', $title),
        ));
    }

    public function startCreationFromList(string $panel): void
    {
        $widget = $this->panel->getWidget($panel);

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-sale-list-create') . ':not([disabled])', $widget, self::TIMEOUT));
    }

    public function getOpenedSale(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::DETAIL), null, self::TIMEOUT);
    }

    public function getOpenedSaleId(): int
    {
        return (int) $this->getOpenedSale()->getAttribute('data-coreshop-sale-id');
    }

    public function getOpenedSaleType(): string
    {
        return (string) $this->getOpenedSale()->getAttribute('data-coreshop-sale-type');
    }

    public function getNumber(): string
    {
        return (string) $this->waitForVisible('css', $this->testId('coreshop-sale-title'), $this->getOpenedSale(), self::TIMEOUT)
            ->getAttribute('data-coreshop-number')
        ;
    }

    public function getStates(): array
    {
        $states = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-state')) as $card) {
            $value = $card->find('css', $this->testId('coreshop-sale-state-value'));
            $states[(string) $card->getAttribute('data-coreshop-state-type')] = (string) $value?->getAttribute('data-coreshop-state');
        }

        return $states;
    }

    public function getStateLabels(): array
    {
        $labels = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-state')) as $card) {
            $value = $card->find('css', $this->testId('coreshop-sale-state-value'));
            $labels[(string) $card->getAttribute('data-coreshop-state-type')] = trim((string) $value?->getText());
        }

        return $labels;
    }

    public function getMetric(string $metric): string
    {
        $card = $this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-metric="%s"] %s', $this->testId('coreshop-sale-metric'), $metric, $this->testId('coreshop-sale-metric-value')),
            $this->getOpenedSale(),
            self::TIMEOUT,
        );

        return $this->text($card);
    }

    public function getRows(string $kind): array
    {
        $rows = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-' . $kind)) as $row) {
            $rows[] = $this->readRow($row);
        }

        return $rows;
    }

    public function getSummary(): array
    {
        $summary = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-summary')) as $row) {
            $value = $row->find('css', $this->testId('coreshop-sale-summary-value'));
            $summary[(string) $row->getAttribute('data-coreshop-key')] = null === $value ? '' : $this->text($value);
        }

        return $summary;
    }

    public function getSummaryLabels(): array
    {
        $labels = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-summary')) as $row) {
            $label = $row->find('css', $this->testId('coreshop-sale-summary-label'));
            $labels[(string) $row->getAttribute('data-coreshop-key')] = null === $label ? '' : $this->text($label);
        }

        return $labels;
    }

    public function getCustomer(): array
    {
        $sale = $this->getOpenedSale();

        return [
            'name' => $this->text($this->waitForVisible('css', $this->testId('coreshop-sale-customer-name'), $sale, self::TIMEOUT)),
            'email' => $this->text($this->waitForVisible('css', $this->testId('coreshop-sale-customer-email'), $sale, self::TIMEOUT)),
        ];
    }

    public function getAddress(string $type): string
    {
        $block = $this->waitForVisible('css', $this->testId('coreshop-sale-block-customer'), $this->getOpenedSale(), self::TIMEOUT);
        $tab = $this->waitForVisible('css', sprintf('.ant-tabs-tab[data-node-key="%s"]', $type), $block, self::TIMEOUT);

        if (!$tab->hasClass('ant-tabs-tab-active')) {
            $this->clickWhenReady($tab);
        }

        $address = $this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-address-type="%s"] %s', $this->testId('coreshop-sale-address'), $type, $this->testId('coreshop-sale-address-text')),
            $block,
            self::TIMEOUT,
        );

        return $this->text($address);
    }

    public function getHistory(): array
    {
        $titles = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-history-item')) as $item) {
            // An entry is its title followed by the date ("27.11.2026 11:58").
            $titles[] = trim((string) preg_replace('/\s*\d{2}\.\d{2}\.\d{4} \d{2}:\d{2}$/', '', $this->text($item)));
        }

        return $titles;
    }

    public function getOrderTransitions(): array
    {
        $block = $this->waitForVisible('css', $this->testId('coreshop-sale-block-info'), $this->getOpenedSale(), self::TIMEOUT);
        $transitions = [];

        foreach ($block->findAll('css', $this->testId('coreshop-sale-transition')) as $button) {
            $transitions[] = (string) $button->getAttribute('data-coreshop-transition');
        }

        return $transitions;
    }

    public function applyOrderTransition(string $transition): void
    {
        $selector = sprintf('%s[data-coreshop-transition="%s"]', $this->testId('coreshop-sale-transition'), $transition);
        $confirm = $this->testId('coreshop-sale-transition-confirm');

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $selector, $this->getOpenedSale(), self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('css', $confirm),
            sprintf('The transition "%s" did not ask for confirmation', $transition),
            self::TIMEOUT,
        );

        $this->clickWhenReady($this->waitForVisible('css', $confirm, null, self::TIMEOUT));
        $this->waitUntilGone('css', $confirm, null, self::TIMEOUT);
    }

    public function reload(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-sale-reload'), $this->getOpenedSale(), self::TIMEOUT));
        $this->getOpenedSale();
    }

    public function canCreate(string $kind): bool
    {
        $this->waitForVisible('css', $this->testId('coreshop-sale-block-' . $kind), $this->getOpenedSale(), self::TIMEOUT);

        return $this->hasVisible('css', $this->testId('coreshop-sale-create-' . $kind), $this->getOpenedSale());
    }

    public function openCreation(string $kind): NodeElement
    {
        $content = $this->testId(sprintf('coreshop-sale-%s-create', $kind));

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId('coreshop-sale-create-' . $kind), $this->getOpenedSale(), self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('css', $content),
            sprintf('The dialog to create a %s did not open', $kind),
            self::TIMEOUT,
        );

        $dialog = $this->waitForVisible('css', $content, null, self::TIMEOUT);

        // Shipments and invoices load the items that are left before they show them.
        $this->waitUntil(
            fn (): bool => 'true' !== $dialog->getAttribute('data-coreshop-loading') &&
                !$this->hasVisible('css', '.ant-skeleton, .ant-spin-spinning', $dialog),
            sprintf('The dialog to create a %s did not finish loading', $kind),
            self::TIMEOUT,
        );

        return $dialog;
    }

    public function confirmCreation(string $kind): void
    {
        $errors = $this->tryToConfirmCreation($kind);

        if ($this->hasVisible('css', $this->testId(sprintf('coreshop-sale-%s-create', $kind)))) {
            throw new \RuntimeException(sprintf(
                'The %s has not been created, Studio shows: "%s".',
                $kind,
                implode('", "', $errors),
            ));
        }
    }

    public function tryToConfirmCreation(string $kind): array
    {
        $content = $this->testId(sprintf('coreshop-sale-%s-create', $kind));

        $this->clickWhenReady($this->waitForVisible('css', $this->testId(sprintf('coreshop-sale-%s-create-confirm', $kind)), null, self::TIMEOUT));

        // Messages of earlier actions can still be visible: only a warning or an error keeps the
        // dialog open, success closes it.
        try {
            $this->waitUntil(
                fn (): bool => !$this->hasVisible('css', $content) || [] !== $this->visibleMessages('.ant-message-error, .ant-message-warning'),
                sprintf('The dialog to create a %s neither closed nor showed a warning', $kind),
                self::TIMEOUT,
            );
        } catch (\RuntimeException) {
        }

        return $this->visibleMessages('.ant-message-notice, .ant-notification-notice');
    }

    public function getDocumentTransitions(string $kind, int $row): array
    {
        $dialog = $this->openStateChange($kind, $row);
        $transitions = [];

        foreach ($dialog->findAll('css', $this->testId('coreshop-state-change-transition')) as $button) {
            $transitions[] = (string) $button->getAttribute('data-coreshop-transition');
        }

        return $transitions;
    }

    public function canChangeDocumentState(string $kind, int $row): bool
    {
        return 'button' === $this->getDocumentState($kind, $row)->getAttribute('role');
    }

    public function applyDocumentTransition(string $kind, int $row, string $transition): void
    {
        $dialog = $this->openStateChange($kind, $row);

        $this->clickWhenReady($this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-transition="%s"]', $this->testId('coreshop-state-change-transition'), $transition),
            $dialog,
            self::TIMEOUT,
        ));
        $this->waitUntilGone('css', $this->testId('coreshop-state-change'), null, self::TIMEOUT);
    }

    public function getDocumentDetails(string $kind, int $row): array
    {
        $detail = $this->testId(sprintf('coreshop-sale-%s-detail', $kind));

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(sprintf('coreshop-sale-%s-open', $kind)), $this->getDocumentRow($kind, $row), self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('css', $detail),
            sprintf('The details of %s %d did not open', $kind, $row),
            self::TIMEOUT,
        );

        $dialog = $this->waitForVisible('css', $detail, null, self::TIMEOUT);
        $fields = [];

        foreach ($dialog->findAll('css', '[data-coreshop-field]') as $field) {
            // A field is a label and a value; the value is the last child.
            $value = $field->find('xpath', './*[last()]');
            $fields[(string) $field->getAttribute('data-coreshop-field')] = null === $value ? '' : $this->text($value);
        }

        $items = [];

        foreach ($dialog->findAll('css', $this->testId('coreshop-sale-document-item')) as $item) {
            $cells = $this->readRow($item);
            $items[] = sprintf('%s x %s', $cells['item'] ?? '', $cells['quantity'] ?? '');
        }

        $fields['items'] = implode(', ', $items);

        return $fields;
    }

    public function closeDialog(): void
    {
        $closeXpath = sprintf(
            '//div[%s][not(contains(@style, "display: none"))]//button[%s]',
            $this->xpathClass('ant-modal-wrap'),
            $this->xpathClass('ant-modal-close'),
        );

        $this->clickWhenReady($this->waitForVisible('xpath', $closeXpath, null, self::TIMEOUT));
        $this->waitUntil(
            fn (): bool => !$this->hasVisible('css', '.ant-modal-wrap .ant-modal-content'),
            'The dialog did not close',
            self::TIMEOUT,
        );
    }

    public function lookUpOrderNumber(string $number): array
    {
        $input = $this->waitForVisible('css', $this->testId('coreshop-order-by-number-input'), null, self::TIMEOUT);

        $this->typeInto($input, $number);
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-order-by-number-confirm'), null, self::TIMEOUT));

        $messages = [];

        $this->waitUntil(
            function () use (&$messages): bool {
                $messages = $this->visibleMessages('.ant-message-error');

                return [] !== $messages || $this->hasVisible('css', $this->testId(self::DETAIL));
            },
            sprintf('Looking up the order number "%s" neither opened an order nor said why', $number),
            self::TIMEOUT,
        );

        return $messages;
    }

    public function isOrderNumberLookupOpen(): bool
    {
        return $this->hasVisible('css', $this->testId('coreshop-order-by-number-input'));
    }

    public function addComment(string $text, bool $notifyCustomer): void
    {
        $input = $this->testId('coreshop-sale-comment-input');
        $block = $this->waitForVisible('css', $this->testId('coreshop-sale-block-comments'), $this->getOpenedSale(), self::TIMEOUT);

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId('coreshop-sale-comment-add'), $block, self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('css', $input),
            'The dialog to add a comment did not open',
            self::TIMEOUT,
        );

        $this->typeInto($this->waitForVisible('css', $input, null, self::TIMEOUT), $text);

        if ($notifyCustomer) {
            $checkbox = $this->waitForVisible('xpath', sprintf(
                '//label[%s][.//*[@data-testid="coreshop-sale-comment-notify"]]',
                $this->xpathClass('ant-checkbox-wrapper'),
            ), null, self::TIMEOUT);

            $this->interactUntil(
                static fn () => $checkbox->click(),
                static fn (): bool => $checkbox->hasClass('ant-checkbox-wrapper-checked'),
                'The comment could not be marked to be sent to the customer',
                self::TIMEOUT,
            );
        }

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-sale-comment-add-confirm'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $input, null, self::TIMEOUT);
        $this->waitUntil(
            fn (): bool => in_array($text, array_column($this->getComments(), 'text'), true),
            sprintf('The comment "%s" is not listed', $text),
            self::TIMEOUT,
        );
    }

    public function getComments(): array
    {
        $comments = [];

        foreach ($this->getOpenedSale()->findAll('css', $this->testId('coreshop-sale-comment')) as $comment) {
            $text = $comment->find('css', $this->testId('coreshop-sale-comment-text'));
            $comments[] = [
                'text' => null === $text ? '' : $this->text($text),
                'notified' => null !== $comment->find('css', $this->testId('coreshop-sale-comment-notified')),
            ];
        }

        return $comments;
    }

    public function deleteComment(string $text): void
    {
        $commentXpath = sprintf(
            '//*[@data-testid="coreshop-sale-comment"][.//*[@data-testid="coreshop-sale-comment-text"][normalize-space(.) = %s]]',
            $this->xpathLiteral($text),
        );
        $confirm = $this->testId('coreshop-sale-comment-delete-confirm');

        // The delete button of a comment only shows while the pointer is over the comment.
        $this->interactUntil(
            function () use ($commentXpath): void {
                $comment = $this->waitForVisible('xpath', $commentXpath, $this->getOpenedSale(), self::TIMEOUT);
                $comment->mouseOver();
                $this->waitForVisible('css', $this->testId('coreshop-sale-comment-delete'), $comment, 5)->click();
            },
            fn (): bool => $this->hasVisible('css', $confirm),
            sprintf('Deleting the comment "%s" did not ask for confirmation', $text),
            self::TIMEOUT,
        );

        $this->clickWhenReady($this->waitForVisible('css', $confirm, null, self::TIMEOUT));
        $this->waitUntil(
            fn (): bool => !$this->hasVisible('xpath', $commentXpath, $this->getOpenedSale()),
            sprintf('The comment "%s" is still listed', $text),
            self::TIMEOUT,
        );
    }

    private function openStateChange(string $kind, int $row): NodeElement
    {
        $dialog = $this->testId('coreshop-state-change');

        $this->interactUntil(
            fn () => $this->getDocumentState($kind, $row)->click(),
            fn (): bool => $this->hasVisible('css', $dialog),
            sprintf('The state of %s %d cannot be changed', $kind, $row),
            self::TIMEOUT,
        );

        return $this->waitForVisible('css', $dialog, null, self::TIMEOUT);
    }

    private function getDocumentState(string $kind, int $row): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(sprintf('coreshop-sale-%s-state', $kind)), $this->getDocumentRow($kind, $row), self::TIMEOUT);
    }

    private function getDocumentRow(string $kind, int $row): NodeElement
    {
        $selector = $this->testId('coreshop-sale-' . $kind);
        $found = null;

        $this->waitUntil(
            function () use ($selector, $row, &$found): bool {
                $rows = array_values(array_filter(
                    $this->getOpenedSale()->findAll('css', $selector),
                    static fn (NodeElement $element): bool => $element->isVisible(),
                ));
                $found = $rows[$row - 1] ?? null;

                return null !== $found;
            },
            sprintf('The %s block has no row %d', $kind, $row),
            self::TIMEOUT,
        );

        /** @var NodeElement $found */
        return $found;
    }

    /**
     * @return array<string, string>
     */
    private function readRow(NodeElement $row): array
    {
        $cells = [];

        foreach ($row->findAll('css', 'td[data-coreshop-column]') as $cell) {
            $cells[(string) $cell->getAttribute('data-coreshop-column')] = $this->text($cell);
        }

        return $cells;
    }

    private function openRow(string $panel, string $rowXpath, string $description): void
    {
        $listing = $this->getListing($panel);

        // The id cell does not start editing or select anything on a double click.
        $this->interactUntil(
            function () use ($listing, $rowXpath): void {
                $row = $this->waitForVisible('xpath', $rowXpath, $listing, self::TIMEOUT);
                $cell = $row->find('css', '[data-testid*="-key-id-"]') ?? $row;
                $cell->doubleClick();
            },
            fn (): bool => $this->hasVisible('css', $this->testId(self::DETAIL)),
            sprintf('The sale %s did not open from the listing', $description),
            self::TIMEOUT,
            5.0,
        );
    }

    private function getListing(string $panel): NodeElement
    {
        $this->waitForListing($panel);

        return $this->waitForVisible('css', '[data-testid$="-listing"]', $this->panel->getWidget($panel), self::TIMEOUT);
    }

    private function waitForListing(string $panel): void
    {
        $widget = $this->panel->getWidget($panel);

        $this->waitUntil(
            fn (): bool => $this->hasVisible('css', '[data-testid$="-listing"]', $widget) &&
                !$this->hasVisible('css', '.ant-skeleton, .ant-spin-spinning', $widget),
            sprintf('The listing of the %s did not load', $panel),
            self::TIMEOUT,
        );
    }

    /**
     * Texts of the messages Studio shows that match the selector.
     *
     * @return list<string>
     */
    private function visibleMessages(string $selector): array
    {
        $messages = [];

        foreach ($this->getDocument()->findAll('css', $selector) as $message) {
            try {
                if ($message->isVisible()) {
                    $messages[] = $this->text($message);
                }
            } catch (\Throwable) {
            }
        }

        return $messages;
    }

    private function text(NodeElement $element): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $element->getText()));
    }
}
