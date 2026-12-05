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

namespace CoreShop\Bundle\TestBundle\Element\Studio;

use Behat\Mink\Element\Element as MinkElement;
use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use Facebook\WebDriver\WebDriverKeys;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class FormElement extends Element implements FormElementInterface
{
    use StudioInteractionTrait;

    private const FIELD_PREFIX = 'coreshop-field-';

    private const ROW = 'coreshop-collection-row';

    private const TAB_PREFIX = 'coreshop-form-tab-';

    private const RELATION = 'coreshop-relation';

    private const SECTION_PREFIX = 'coreshop-form-section-';

    /**
     * How long a field may take to show up or to take over a value.
     */
    private const FIELD_TIMEOUT = 20;

    public function hasField(string $field, ?NodeElement $scope = null): bool
    {
        return null !== $this->findField($field, $scope);
    }

    public function setValue(string $field, string $value, ?NodeElement $scope = null): void
    {
        $input = $this->getInput($field, $scope);

        $this->typeInto($input, $value);

        if (null !== $input->find('xpath', sprintf('ancestor::*[%s]', $this->xpathClass('ant-picker')))) {
            // A date picker only takes over what has been typed when it gets confirmed.
            $this->webElement($input)->sendKeys(WebDriverKeys::ENTER);
        }

        // Number inputs normalise what has been typed when they lose the focus.
        $this->executeOn($input, 'arguments[0].blur();');

        $this->waitUntil(
            fn (): bool => $this->sameValue($value, (string) $this->getInput($field, $scope)->getValue()),
            sprintf('The field "%s" did not take over the value "%s"', $field, $value),
            self::FIELD_TIMEOUT,
        );
    }

    public function type(string $field, string $value, ?NodeElement $scope = null): void
    {
        $input = $this->getInput($field, $scope);

        $this->typeInto($input, $value);
        $this->executeOn($input, 'arguments[0].blur();');
    }

    public function getValue(string $field, ?NodeElement $scope = null): string
    {
        $control = $this->getControl($field, $scope);

        if (null !== $relation = $control->find('css', $this->testId(self::RELATION))) {
            return implode(', ', $this->getRelatedPaths($relation));
        }

        if (null !== $transfer = $control->find('css', '.ant-transfer')) {
            return implode(', ', $this->getTransferItems($transfer, true));
        }

        if (null !== $select = $control->find('css', '.ant-select')) {
            return implode(', ', $this->getSelectedOptions($select));
        }

        if (null !== $switch = $control->find('css', 'button[role="switch"]')) {
            return 'true' === $switch->getAttribute('aria-checked') ? 'on' : 'off';
        }

        if (null !== $checkbox = $control->find('css', 'input[type="checkbox"]')) {
            return $checkbox->isChecked() ? 'on' : 'off';
        }

        if (null !== $input = $control->find('css', 'textarea, input')) {
            return (string) $input->getValue();
        }

        return trim($control->getText());
    }

    public function getLabel(string $field, ?NodeElement $scope = null): string
    {
        $label = $this->getField($field, $scope)->find('css', '.ant-form-item-label label');

        return null === $label ? '' : trim($label->getText());
    }

    public function waitForValue(string $field, string $expected, ?NodeElement $scope = null): bool
    {
        try {
            $this->waitUntil(
                fn (): bool => $this->sameValue($expected, $this->getValue($field, $scope)),
                'The field did not change',
                self::FIELD_TIMEOUT,
            );
        } catch (\RuntimeException) {
            return false;
        }

        return true;
    }

    public function switchTo(string $field, bool $on, ?NodeElement $scope = null): void
    {
        $expected = $on ? 'on' : 'off';
        // A switch, or a checkbox (the hand-written tables use those).
        $toggle = $this->waitForVisible('css', 'button[role="switch"], .ant-checkbox', $this->getField($field, $scope), self::FIELD_TIMEOUT);

        if ($expected !== $this->getValue($field, $scope)) {
            $this->clickWhenReady($toggle);
        }

        $this->waitUntil(
            fn (): bool => $expected === $this->getValue($field, $scope),
            sprintf('The field "%s" did not switch %s', $field, $expected),
            self::FIELD_TIMEOUT,
        );
    }

    public function select(string $field, string $option, ?NodeElement $scope = null): void
    {
        $this->chooseSelectOption($this->getSelect($field, $scope), $option);
    }

    public function deselect(string $field, string $option, ?NodeElement $scope = null): void
    {
        // A select that loads its options shows the stored values (ids) until the labels are there.
        try {
            $this->waitUntil(
                fn (): bool => in_array($option, $this->getSelectedOptions($this->getSelect($field, $scope)), true),
                'The option is not selected',
                self::FIELD_TIMEOUT,
            );
        } catch (\RuntimeException) {
            // removeSelectedOption() tells what is selected instead.
        }

        $this->removeSelectedOption($this->getSelect($field, $scope), $option);
    }

    public function getOptions(string $field, ?NodeElement $scope = null): array
    {
        return $this->getSelectOptions($this->getSelect($field, $scope));
    }

    public function addTag(string $field, string $tag, ?NodeElement $scope = null): void
    {
        $select = $this->getSelect($field, $scope);
        $input = $this->waitForVisible('css', 'input.ant-select-selection-search-input', $select, self::FIELD_TIMEOUT);

        $this->clickWhenReady($this->waitForVisible('css', '.ant-select-selector', $select));
        $this->webElement($input)->sendKeys($tag . "\n");

        $this->waitUntil(
            fn (): bool => in_array($tag, $this->getSelectedOptions($this->getSelect($field, $scope)), true),
            sprintf('The field "%s" did not take over the tag "%s"', $field, $tag),
            self::FIELD_TIMEOUT,
        );

        $this->executeOn($input, 'arguments[0].blur();');
    }

    public function isDisabled(string $field, ?NodeElement $scope = null): bool
    {
        $control = $this->getControl($field, $scope);

        return null !== $control->find('css', '.ant-select-disabled, .ant-switch-disabled, .ant-input-number-disabled, input[disabled], textarea[disabled]');
    }

    public function getFieldErrors(string $field, ?NodeElement $scope = null): array
    {
        $errors = [];

        foreach ($this->getField($field, $scope)->findAll('css', '.ant-form-item-explain-error') as $error) {
            $errors[] = trim($error->getText());
        }

        return $errors;
    }

    public function addRow(string $field, ?NodeElement $scope = null): void
    {
        $rows = $this->countRows($field, $scope);

        $this->clickWhenReady($this->waitForVisible(
            'css',
            $this->testId('coreshop-collection-add'),
            $this->getField($field, $scope),
            self::FIELD_TIMEOUT,
        ));

        $this->waitUntil(
            fn (): bool => $rows + 1 === $this->countRows($field, $scope),
            sprintf('The collection "%s" did not get a new row', $field),
            self::FIELD_TIMEOUT,
        );
    }

    public function removeRow(string $field, int $row, ?NodeElement $scope = null): void
    {
        $rows = $this->countRows($field, $scope);
        $rowElement = $this->getField(sprintf('%s[%d]', $field, $row), $scope);

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-collection-remove'), $rowElement));

        // Grids ask for confirmation, cards remove the row right away.
        $this->waitUntil(
            function () use ($rows, $field, $scope): bool {
                $confirm = $this->getDocument()->find('css', $this->testId('coreshop-collection-remove-confirm'));

                if (null !== $confirm && $confirm->isVisible()) {
                    $confirm->click();
                }

                return $rows - 1 === $this->countRows($field, $scope);
            },
            sprintf('Row %d of the collection "%s" did not get removed', $row, $field),
            self::FIELD_TIMEOUT,
        );
    }

    public function countRows(string $field, ?NodeElement $scope = null): int
    {
        return count($this->findRows($this->getField($field, $scope)));
    }

    public function fill(string $field, string $value, ?NodeElement $scope = null): void
    {
        $control = $this->getControl($field, $scope);

        if (null !== $control->find('css', $this->testId(self::RELATION))) {
            $this->fillRelation($field, $value, $scope);

            return;
        }

        if (null !== $control->find('css', '.ant-transfer')) {
            $this->fillTransfer($field, $value, $scope);

            return;
        }

        if (null !== $select = $control->find('css', '.ant-select')) {
            $this->fillSelect($field, $select, $value, $scope);

            return;
        }

        if (null !== $control->find('css', 'button[role="switch"], input[type="checkbox"]')) {
            if (!in_array($value, ['on', 'off'], true)) {
                throw new \InvalidArgumentException(sprintf('The field "%s" is a switch, it can be set to "on" or "off", not to "%s".', $field, $value));
            }

            $this->switchTo($field, 'on' === $value, $scope);

            return;
        }

        $this->setValue($field, $value, $scope);
    }

    public function openTab(string $tab, ?NodeElement $scope = null): NodeElement
    {
        $label = $this->getTabLabel($tab, $scope);

        if (!$this->isSelectedTab($label)) {
            $this->clickWhenReady($label);

            $this->waitUntil(
                fn (): bool => $this->isSelectedTab($this->getTabLabel($tab, $scope)),
                sprintf('The tab "%s" did not open', $tab),
                self::FIELD_TIMEOUT,
            );
        }

        // The tab names the element that holds its content.
        $paneId = (string) $this->getTabButton($this->getTabLabel($tab, $scope))->getAttribute('aria-controls');

        return $this->waitForVisible('xpath', sprintf('//*[@id=%s]', $this->xpathLiteral($paneId)), null, self::FIELD_TIMEOUT);
    }

    public function hasTab(string $tab, ?NodeElement $scope = null): bool
    {
        return $this->hasVisible('css', $this->testId(self::TAB_PREFIX . $tab), $scope);
    }

    public function isTabOpen(string $tab, ?NodeElement $scope = null): bool
    {
        return $this->isSelectedTab($this->getTabLabel($tab, $scope));
    }

    public function isTabDisabled(string $tab, ?NodeElement $scope = null): bool
    {
        return 'true' === $this->getTabButton($this->getTabLabel($tab, $scope))->getAttribute('aria-disabled');
    }

    public function openSection(string $section, ?NodeElement $scope = null): NodeElement
    {
        $this->interactUntil(
            fn () => $this->getSectionHeader($section, $scope)?->click(),
            fn (): bool => $this->isSectionOpen($section, $scope),
            sprintf('The section "%s" did not open', $section),
            self::FIELD_TIMEOUT,
        );

        return $this->getSection($section, $scope);
    }

    public function isSectionOpen(string $section, ?NodeElement $scope = null): bool
    {
        $header = $this->getSectionHeader($section, $scope);

        // A section that cannot collapse has no header and is always open.
        return null === $header || 'true' === $header->getAttribute('aria-expanded');
    }

    private function getSection(string $section, ?NodeElement $scope): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::SECTION_PREFIX . $section), $scope, self::FIELD_TIMEOUT);
    }

    private function getSectionHeader(string $section, ?NodeElement $scope): ?NodeElement
    {
        return $this->getSection($section, $scope)->find('css', '.ant-collapse-header');
    }

    private function getTabLabel(string $tab, ?NodeElement $scope): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::TAB_PREFIX . $tab), $scope, self::FIELD_TIMEOUT);
    }

    /**
     * The element with the tab role around the label of a tab, it knows whether the tab is
     * selected or disabled and which element holds its content.
     */
    private function getTabButton(NodeElement $label): NodeElement
    {
        $button = $label->find('xpath', 'ancestor::*[@role="tab"][1]');

        if (null === $button) {
            throw new \RuntimeException('The tab label is not inside a tab.');
        }

        return $button;
    }

    private function isSelectedTab(NodeElement $label): bool
    {
        return 'true' === $this->getTabButton($label)->getAttribute('aria-selected');
    }

    /**
     * Makes a relation field reference exactly the elements with the given paths: picks the
     * missing ones in the element selector of Studio and removes the others.
     */
    private function fillRelation(string $field, string $value, ?NodeElement $scope): void
    {
        $wanted = '' === $value ? [] : array_map('trim', explode(',', $value));
        $relation = $this->getRelation($field, $scope);
        $current = $this->getRelatedPaths($relation);

        if ('true' !== $relation->getAttribute('data-coreshop-multiple')) {
            if (count($wanted) > 1) {
                throw new \InvalidArgumentException(sprintf('The field "%s" takes one element, not %d.', $field, count($wanted)));
            }

            if ($wanted === $current) {
                return;
            }

            if ([] === $wanted) {
                $this->clickWhenReady($this->getRelationButton($relation, 'trash'));
            } else {
                $this->pickInElementSelector($relation, $wanted);
            }
        } else {
            foreach (array_diff($current, $wanted) as $path) {
                $row = $this->waitForVisible('xpath', sprintf(
                    './/tr[starts-with(@data-testid, "row-")][.//*[substring(@data-testid, string-length(@data-testid) - 8) = "-fullpath"][normalize-space(.)=%s]]',
                    $this->xpathLiteral($path),
                ), $relation, self::FIELD_TIMEOUT);

                $this->clickWhenReady($this->getRelationButton($row, 'trash'));
                // Studio asks whether the relation should really be removed.
                $this->clickWhenReady($this->waitForVisible('css', $this->testId('form-modal-ok-button'), null, self::FIELD_TIMEOUT));
                $this->waitUntil(
                    fn (): bool => !in_array($path, $this->getRelatedPaths($this->getRelation($field, $scope)), true),
                    sprintf('"%s" did not disappear from the relation "%s"', $path, $field),
                    self::FIELD_TIMEOUT,
                );
            }

            if ([] !== $missing = array_values(array_diff($wanted, $current))) {
                $this->pickInElementSelector($relation, $missing);
            }
        }

        sort($wanted);

        $this->waitUntil(
            function () use ($field, $scope, $wanted): bool {
                $paths = $this->getRelatedPaths($this->getRelation($field, $scope));
                sort($paths);

                return $wanted === $paths;
            },
            sprintf('The field "%s" did not take over "%s"', $field, $value),
            self::FIELD_TIMEOUT,
        );
    }

    private function getRelation(string $field, ?NodeElement $scope): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::RELATION), $this->getControl($field, $scope), self::FIELD_TIMEOUT);
    }

    /**
     * Full paths of the elements a relation field references, the way the field shows them.
     *
     * @return list<string>
     */
    private function getRelatedPaths(NodeElement $relation): array
    {
        if ('true' !== $relation->getAttribute('data-coreshop-multiple')) {
            // Studio shows the element as a tag in front of the (empty, read-only) input.
            $path = trim((string) $relation->find('css', '.ant-input-prefix .tag-content')?->getText());

            return '' === $path ? [] : [$path];
        }

        $paths = [];

        foreach ($relation->findAll('css', 'tr[data-testid^="row-"] [data-testid$="-fullpath"]') as $cell) {
            $paths[] = trim($cell->getText());
        }

        return $paths;
    }

    /**
     * The buttons of the relation widgets of Studio carry no test id, they are told apart by
     * their icon (`folder-search` opens the element selector, `trash` empties the field).
     */
    private function getRelationButton(NodeElement $relation, string $icon): NodeElement
    {
        return $this->waitForVisible(
            'xpath',
            sprintf('.//button[.//*[%s]]', $this->xpathClass('pimcore-icon-' . $icon)),
            $relation,
            self::FIELD_TIMEOUT,
        );
    }

    /**
     * Picks elements in the element selector of Studio (a dialog with a listing of the allowed
     * objects or documents) by their full path.
     *
     * @param list<string> $paths
     */
    private function pickInElementSelector(NodeElement $relation, array $paths): void
    {
        $this->clickWhenReady($this->getRelationButton($relation, 'folder-search'));

        $this->pickElements($paths);
    }

    public function pickElements(array $paths): void
    {
        $dialogXpath = '//div[@role="dialog"][.//*[@data-testid="search-term-filter-input"]]';
        $dialog = $this->waitForVisible('xpath', $dialogXpath, null, self::FIELD_TIMEOUT);

        $this->showNewestElementsFirst($dialog);

        foreach ($paths as $path) {
            $rowXpath = sprintf(
                './/tr[starts-with(@data-testid, "row-")][.//*[contains(@data-testid, "-key-fullpath-")][normalize-space(.)=%s]]',
                $this->xpathLiteral($path),
            );

            try {
                $row = $this->waitForVisible('xpath', $rowXpath, $dialog, self::FIELD_TIMEOUT);
            } catch (\RuntimeException $exception) {
                $listed = [];

                foreach ($dialog->findAll('css', 'tr[data-testid^="row-"] [data-testid*="-key-fullpath-"]') as $cell) {
                    $listed[] = trim($cell->getText());
                }

                throw new \RuntimeException(sprintf(
                    'The element selector does not list "%s", it lists: "%s".',
                    $path,
                    implode('", "', $listed),
                ), 0, $exception);
            }

            $this->selectElementSelectorRow($dialog, $rowXpath, $path);
        }

        // The button that applies the selection is the primary button of the dialog (the other
        // one belongs to the search field); it is disabled until something is selected.
        $applyXpath = sprintf(
            './/button[%s][not(%s)][not(@disabled)]',
            $this->xpathClass('ant-btn-primary'),
            $this->xpathClass('ant-input-search-button'),
        );

        $this->waitForVisible('xpath', $applyXpath, $dialog, self::FIELD_TIMEOUT);

        // Apply until this dialog has closed: a click that lands while the grid re-renders after
        // the selection is lost (seen in parallel runs). Another selector can open right after
        // this one (the company assignment asks for the customer, then for the company).
        $this->interactUntil(
            function () use ($dialog, $applyXpath): void {
                $apply = $this->findVisible('xpath', $applyXpath, $dialog);

                if (null === $apply) {
                    throw new \RuntimeException('The button that applies the selection is not there.');
                }

                $apply->click();
            },
            static function () use ($dialog): bool {
                try {
                    return !$dialog->isVisible();
                } catch (\Throwable) {
                    return true;
                }
            },
            'The element selector did not close',
            self::FIELD_TIMEOUT,
            3.0,
        );
    }

    /**
     * Selects a row of the element selector. A selector for several elements has a selection column
     * with checkboxes; one for a single element (Studio 2026.3) has none: a click on the row selects
     * it (and a second click deselects it), the row is then marked as selected.
     */
    private function selectElementSelectorRow(NodeElement $dialog, string $rowXpath, string $path): void
    {
        $selection = '[data-testid$="-selection"] .ant-checkbox-wrapper, [data-testid$="-selection"] .ant-radio-wrapper';
        $row = $this->waitForVisible('xpath', $rowXpath, $dialog, self::FIELD_TIMEOUT);

        if (null !== $this->findVisible('css', $selection, $row)) {
            $this->clickWhenReady($this->waitForVisible('css', $selection, $row));

            return;
        }

        $selectedRowXpath = sprintf('%s[%s]', $rowXpath, $this->xpathClass('ant-table-row-selected'));

        $this->interactUntil(
            function () use ($dialog, $rowXpath, $selectedRowXpath): void {
                if (null !== $dialog->find('xpath', $selectedRowXpath)) {
                    return;
                }

                $this->findVisible('xpath', $rowXpath . '//*[contains(@data-testid, "-key-fullpath-")]', $dialog)?->click();
            },
            fn (): bool => null !== $dialog->find('xpath', $selectedRowXpath),
            sprintf('The element selector did not select "%s"', $path),
            self::FIELD_TIMEOUT,
        );
    }

    /**
     * Sorts the listing of the element selector by id, newest first.
     *
     * The listing is read from the search index of Pimcore, 20 entries per page. The index of
     * the test environment still knows elements earlier scenarios created (their deletion
     * does not reach it): they render no row, but they fill the first pages. The elements of the
     * running scenario have the highest ids.
     */
    private function showNewestElementsFirst(NodeElement $dialog): void
    {
        $sorterXpath = sprintf('(.//thead//*[%s])[1]', $this->xpathClass('sort-button'));

        $this->waitUntil(
            function () use ($dialog, $sorterXpath): bool {
                $sorter = $dialog->find('xpath', $sorterXpath);

                if (null === $sorter || !$sorter->isVisible()) {
                    return false;
                }

                if ($sorter->hasClass('sort-button--sorting-desc')) {
                    return true;
                }

                $sorter->click();

                return false;
            },
            'The element selector could not be sorted by id',
            self::FIELD_TIMEOUT,
        );
    }

    /**
     * Makes a transfer (two lists, "available" and "selected") hold exactly the given items on
     * its selected side: ticks the items that are on the wrong side and moves them over.
     */
    private function fillTransfer(string $field, string $value, ?NodeElement $scope): void
    {
        $wanted = '' === $value ? [] : array_map('trim', explode(',', $value));

        foreach ([false, true] as $selectedSide) {
            $transfer = $this->getTransfer($field, $scope);
            $present = $this->getTransferItems($transfer, $selectedSide);
            // Wanted items leave the available side, unwanted ones leave the selected side.
            $move = $selectedSide ? array_diff($present, $wanted) : array_intersect($present, $wanted);

            if ([] === $move) {
                continue;
            }

            $list = $transfer->findAll('css', '.ant-transfer-list')[$selectedSide ? 1 : 0];

            foreach ($move as $title) {
                $this->clickWhenReady($this->waitForVisible(
                    'xpath',
                    sprintf('.//li[%s][@title=%s]', $this->xpathClass('ant-transfer-list-content-item'), $this->xpathLiteral($title)),
                    $list,
                    self::FIELD_TIMEOUT,
                ));
            }

            $this->clickWhenReady($transfer->findAll('css', '.ant-transfer-operation button')[$selectedSide ? 1 : 0]);
        }

        sort($wanted);

        $this->waitUntil(
            function () use ($field, $scope, $wanted): bool {
                $selected = $this->getTransferItems($this->getTransfer($field, $scope), true);
                sort($selected);

                return $wanted === $selected;
            },
            sprintf('The field "%s" did not take over "%s"', $field, $value),
            self::FIELD_TIMEOUT,
        );
    }

    private function getTransfer(string $field, ?NodeElement $scope): NodeElement
    {
        return $this->waitForVisible('css', '.ant-transfer', $this->getControl($field, $scope), self::FIELD_TIMEOUT);
    }

    /**
     * Titles of the items on one side of a transfer.
     *
     * @return list<string>
     */
    private function getTransferItems(NodeElement $transfer, bool $selectedSide): array
    {
        $list = $transfer->findAll('css', '.ant-transfer-list')[$selectedSide ? 1 : 0] ?? null;
        $titles = [];

        foreach ($list?->findAll('css', '.ant-transfer-list-content-item') ?? [] as $item) {
            $titles[] = (string) $item->getAttribute('title');
        }

        return $titles;
    }

    private function fillSelect(string $field, NodeElement $select, string $value, ?NodeElement $scope): void
    {
        $multiple = $select->hasClass('ant-select-multiple');
        $wanted = '' === $value ? [] : ($multiple ? array_map('trim', explode(',', $value)) : [$value]);
        $selected = $this->getSelectedOptions($select);

        if ($multiple) {
            foreach (array_diff($selected, $wanted) as $option) {
                $this->deselect($field, $option, $scope);
            }
        } elseif ([] === $wanted && [] !== $selected) {
            throw new \InvalidArgumentException(sprintf('Clearing the select "%s" is not supported.', $field));
        }

        foreach (array_diff($wanted, $selected) as $option) {
            $this->select($field, $option, $scope);
        }
    }

    /**
     * The part of a field that holds its widget (without the label).
     */
    private function getControl(string $field, ?NodeElement $scope): NodeElement
    {
        $wrapper = $this->getField($field, $scope);

        return $wrapper->find('css', '.ant-form-item-control') ?? $wrapper;
    }

    private function getInput(string $field, ?NodeElement $scope): NodeElement
    {
        $control = $this->getControl($field, $scope);
        $input = $control->find('css', '.ant-input-number-input, textarea, input:not(.ant-select-selection-search-input)');

        if (null === $input) {
            throw new \RuntimeException(sprintf('The field "%s" is not a text or number input.', $field));
        }

        return $input;
    }

    private function getSelect(string $field, ?NodeElement $scope): NodeElement
    {
        $select = $this->getControl($field, $scope)->find('css', '.ant-select');

        if (null === $select) {
            throw new \RuntimeException(sprintf('The field "%s" is not a select.', $field));
        }

        return $select;
    }

    private function getField(string $field, ?NodeElement $scope): NodeElement
    {
        $found = null;

        $this->waitUntil(
            function () use ($field, $scope, &$found): bool {
                $found = $this->findField($field, $scope);

                return null !== $found;
            },
            sprintf('There is no visible form field "%s"', $field),
            self::FIELD_TIMEOUT,
        );

        /** @var NodeElement $found */
        return $found;
    }

    /**
     * Resolves a field path (see {@see FormElementInterface}) to the wrapper of the field, or
     * to the row itself when the path ends with a row number.
     */
    private function findField(string $path, ?MinkElement $scope): ?NodeElement
    {
        if (self::SELF === $path) {
            return $scope instanceof NodeElement ? $scope : null;
        }

        $scope ??= $this->getDocument();

        // A dotted name can be one field: compound fields are flattened to "parent.child".
        if (!str_contains($path, '[') && null !== $field = $this->findVisible('css', $this->testId(self::FIELD_PREFIX . $path), $scope)) {
            return $field;
        }

        if (1 !== preg_match('/^(?<name>[^.\[\]]+)(?:\[(?<row>\d+)\])?(?:\.(?<rest>.+))?$/', $path, $matches)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a valid form field path.', $path));
        }

        $field = $this->findVisible('css', $this->testId(self::FIELD_PREFIX . $matches['name']), $scope);

        if (null === $field) {
            return null;
        }

        if ('' !== ($matches['row'] ?? '')) {
            $field = $this->findRows($field)[(int) $matches['row'] - 1] ?? null;

            if (null === $field) {
                return null;
            }
        }

        if ('' === ($matches['rest'] ?? '')) {
            return $field;
        }

        // The rest of the path is looked up inside the field (or the row) found so far.
        return $this->findField($matches['rest'], $field);
    }

    /**
     * The rows of a collection, without the rows of collections inside its rows.
     *
     * @return list<NodeElement>
     */
    private function findRows(NodeElement $collection): array
    {
        $rowAncestor = sprintf('ancestor::*[@data-testid="%s"]', self::ROW);
        $depth = count($collection->findAll('xpath', $rowAncestor));

        return array_values(array_filter(
            $collection->findAll('xpath', sprintf('.//*[@data-testid="%s"][count(%s) = %d]', self::ROW, $rowAncestor, $depth)),
            static fn (NodeElement $row): bool => $row->isVisible(),
        ));
    }

    /**
     * Number inputs show "20" for a typed "20.0" (and the other way round with a precision).
     */
    private function sameValue(string $expected, string $actual): bool
    {
        if (is_numeric($expected) && is_numeric($actual)) {
            return (float) $expected === (float) $actual;
        }

        return $expected === $actual;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FormElement::class, 'CoreShop\Behat\Element\Studio\FormElement');
