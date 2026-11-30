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

class IndexColumnsElement extends Element implements IndexColumnsElementInterface
{
    use StudioInteractionTrait;

    private const CLASS_TREE = 'coreshop-index-class-definition';

    private const CLASS_FIELD = 'coreshop-index-class-field';

    private const COLUMNS = 'coreshop-index-columns';

    private const COLUMN = 'coreshop-index-column';

    private const DIALOG = 'coreshop-index-column-dialog';

    /**
     * How long the tab may take to catch up with an interaction.
     */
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
        $pane = $this->getPane();

        if (null !== $this->findVisible('css', $this->testId('coreshop-index-no-class'), $pane)) {
            return;
        }

        $this->waitForVisible('css', $this->testId(self::CLASS_TREE) . '[data-coreshop-loading="false"]', $pane, self::TIMEOUT);
    }

    public function getClassFields(): array
    {
        $this->open();

        $fields = [];

        foreach ($this->getTree()->findAll('css', $this->testId(self::CLASS_FIELD)) as $field) {
            $fields[(string) $field->getAttribute('data-coreshop-section')][] = (string) $field->getAttribute('data-coreshop-field');
        }

        return $fields;
    }

    public function addClassField(string $field): void
    {
        $this->open();

        [$section, $name] = $this->splitClassField($field);
        $selector = sprintf(
            '%s[data-coreshop-section=%s][data-coreshop-field=%s]',
            $this->testId(self::CLASS_FIELD),
            json_encode($section),
            json_encode($name),
        );

        $node = $this->getTree()->find('css', $selector);

        if (null === $node) {
            throw new \RuntimeException(sprintf('The class tree has no field "%s". It offers: %s.', $field, $this->describeClassFields()));
        }

        $this->executeOn($node, 'arguments[0].scrollIntoView({block: "center"});');
        $this->runContextAction($node, 'coreshop-index-class-field-add', sprintf('the class field "%s"', $field));
        $this->waitForDialog();
    }

    public function openColumn(string $name): void
    {
        $this->runContextAction($this->getColumn($name), 'coreshop-index-column-edit', sprintf('the column "%s"', $name));
        $this->waitForDialog();
    }

    public function removeColumn(string $name): void
    {
        $columns = $this->getColumns();

        $this->runContextAction($this->getColumn($name), 'coreshop-index-column-delete', sprintf('the column "%s"', $name));

        array_splice($columns, (int) array_search($name, $columns, true), 1);

        $this->waitUntil(
            fn (): bool => $columns === $this->getColumns(),
            sprintf('The column "%s" did not disappear', $name),
            self::TIMEOUT,
        );
    }

    public function getColumns(): array
    {
        return array_keys($this->getColumnTypes());
    }

    public function getColumnTypes(): array
    {
        $this->open();

        $columns = [];
        $list = $this->waitForVisible('css', $this->testId(self::COLUMNS), $this->getPane(), self::TIMEOUT);

        foreach ($list->findAll('css', $this->testId(self::COLUMN)) as $column) {
            $columns[(string) $column->getAttribute('data-coreshop-name')] = (string) $column->getAttribute('data-coreshop-column-type');
        }

        return $columns;
    }

    public function isColumnDialogOpen(): bool
    {
        return $this->hasVisible('css', $this->testId(self::DIALOG));
    }

    public function getColumnDialog(): NodeElement
    {
        $dialog = $this->waitForVisible('css', $this->testId(self::DIALOG), null, self::TIMEOUT);

        // The configuration forms of getters and interpreters load their schema.
        $this->waitUntilGone('css', '.ant-skeleton, .ant-spin-spinning', $dialog, self::TIMEOUT);

        return $dialog;
    }

    public function applyColumnDialog(): bool
    {
        $apply = $this->waitForVisible('css', $this->testId('coreshop-index-column-apply'), null, self::TIMEOUT);

        $this->clickWhenReady($apply);

        // Validation is asynchronous: the dialog either closes or shows errors.
        $this->waitUntil(
            fn (): bool => !$this->isColumnDialogOpen() || [] !== $this->getColumnDialogErrors(),
            'The column dialog neither closed nor showed an error',
            self::TIMEOUT,
        );

        return !$this->isColumnDialogOpen();
    }

    public function getColumnDialogErrors(): array
    {
        $errors = [];
        $dialog = $this->findVisible('css', $this->testId(self::DIALOG));

        if (null === $dialog) {
            return [];
        }

        foreach ($dialog->findAll('css', '.ant-form-item-explain-error') as $error) {
            if ($error->isVisible()) {
                $errors[] = trim($error->getText());
            }
        }

        return $errors;
    }

    public function closeColumnDialog(): void
    {
        $dialog = $this->getColumnDialog();
        $close = $dialog->find('xpath', sprintf('ancestor::*[%s][1]//button[%s]', $this->xpathClass('ant-modal-content'), $this->xpathClass('ant-modal-close')));

        if (null === $close) {
            throw new \RuntimeException('The column dialog has no close button.');
        }

        $this->clickWhenReady($close);
        $this->waitUntilGone('css', $this->testId(self::DIALOG), null, self::TIMEOUT);
    }

    public function getHint(): ?string
    {
        $hint = $this->findVisible('css', $this->testId('coreshop-index-no-class'), $this->getPane());

        return null === $hint ? null : trim($hint->getText());
    }

    /**
     * The content of the "Fields" tab, opened.
     */
    private function getPane(): NodeElement
    {
        return $this->form->openTab('fields', $this->entityManager->getDetail());
    }

    private function getTree(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::CLASS_TREE) . '[data-coreshop-loading="false"]', $this->getPane(), self::TIMEOUT);
    }

    private function getColumn(string $name): NodeElement
    {
        $this->open();

        $column = $this->getPane()->find('css', sprintf('%s[data-coreshop-name=%s]', $this->testId(self::COLUMN), json_encode($name)));

        if (null === $column) {
            throw new \RuntimeException(sprintf('The index has no column "%s", it has: "%s".', $name, implode('", "', $this->getColumns())));
        }

        return $column;
    }

    /**
     * Runs an action of the context menu of a tree node (Studio's tree element shows the
     * actions of a node there). The menu key of the action ends the `data-menu-id` of the entry.
     */
    private function runContextAction(NodeElement $node, string $menuKey, string $description): void
    {
        $action = sprintf('.ant-dropdown-menu-item[data-menu-id$="-%s"]', $menuKey);

        // A right click right after the tree has been rendered can get lost.
        $this->interactUntil(
            fn () => $this->waitForVisible('css', '.ant-tree-title__btn', $node, self::TIMEOUT)->rightClick(),
            fn (): bool => $this->hasVisible('css', $action),
            sprintf('The context menu of %s did not open', $description),
        );

        $this->clickWhenReady($this->waitForVisible('css', $action));
        $this->waitUntilGone('css', $action, null, self::TIMEOUT);
    }

    private function waitForDialog(): void
    {
        $this->getColumnDialog();

        // The dialog fills its form in an effect after it has been rendered.
        $this->waitUntil(
            fn (): bool => '' !== $this->form->getValue('objectKey', $this->getColumnDialog()),
            'The column dialog did not show the field of the column',
            self::TIMEOUT,
        );
    }

    /**
     * @return array{0: string, 1: string} section and name
     */
    private function splitClassField(string $field): array
    {
        $parts = array_map('trim', explode('>', $field, 2));

        if (2 !== count($parts) || '' === $parts[0] || '' === $parts[1]) {
            throw new \InvalidArgumentException(sprintf('"%s" does not address a field of the class, expected "section > field", e.g. "fields > sku".', $field));
        }

        return [$parts[0], $parts[1]];
    }

    private function describeClassFields(): string
    {
        $sections = [];

        foreach ($this->getClassFields() as $section => $fields) {
            $sections[] = sprintf('%s > %s', $section, implode(', ', $fields));
        }

        return implode('; ', $sections);
    }
}
