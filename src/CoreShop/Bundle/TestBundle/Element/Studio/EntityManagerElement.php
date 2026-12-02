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

use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class EntityManagerElement extends Element implements EntityManagerElementInterface
{
    use StudioInteractionTrait;

    private const LIST_ITEM_PREFIX = 'coreshop-entity-list-item-';

    private const LIST_GROUP_PREFIX = 'coreshop-entity-list-group-';

    private const TAB_PREFIX = 'coreshop-entity-tab-';

    /**
     * How long a list or a tab bar may take to catch up with an expectation.
     */
    private const EXPECTATION_TIMEOUT = 15;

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

    public function createEntry(string $panel, string $name): void
    {
        $this->submitCreateDialog($panel, $name);

        $this->waitUntil(
            fn (): bool => !$this->isCreateDialogOpen(),
            sprintf('The dialog to create "%s" in the %s did not close', $name, $panel),
        );
    }

    public function submitCreateDialog(string $panel, string $name): void
    {
        $widget = $this->panel->getWidget($panel);

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-list-new'), $widget));

        // The dropdown and the modal are rendered into portals at the end of the document.
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-list-add')));

        $okButton = $this->testId('form-modal-ok-button');
        $this->waitForVisible('css', $okButton);

        if ('' !== $name) {
            $this->typeInto($this->waitForVisible('css', '.ant-modal-wrap input'), $name);
        }

        // A click on OK while the dialog is still opening can get lost (the dialog stays open, no
        // validation message). Studio drops the test id of the button once it has taken the
        // click (it shows it as loading), so the click is repeated only while the button is
        // still there unchanged and the dialog shows no error.
        $this->interactUntil(
            fn () => $this->getDocument()->find('css', $okButton)?->click(),
            fn (): bool => !$this->hasVisible('css', $okButton) || [] !== $this->getCreateDialogErrors(),
            sprintf('The dialog to create "%s" in the %s did not take the click on OK', $name, $panel),
        );
    }

    /**
     * Studio replaces the properties of the OK button once it has been clicked (to show it as
     * loading), which drops its test id: only the cancel button identifies the dialog reliably.
     */
    public function isCreateDialogOpen(): bool
    {
        return $this->hasVisible('css', $this->testId('form-modal-cancel-button'));
    }

    public function getCreateDialogErrors(): array
    {
        $errors = [];

        foreach ($this->getDocument()->findAll('css', '.ant-modal-wrap .ant-form-item-explain-error') as $error) {
            if ($error->isVisible()) {
                $errors[] = trim($error->getText());
            }
        }

        return $errors;
    }

    public function cancelCreateDialog(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('form-modal-cancel-button')));
        $this->waitUntilGone('css', $this->testId('form-modal-cancel-button'));
    }

    public function hasEntry(string $panel, string $name, ?bool $expected = null): bool
    {
        $widget = $this->panel->getWidget($panel);

        if (null === $expected) {
            return null !== $this->findListItem($widget, $name);
        }

        if (false === $expected) {
            // Before the list has been answered it lists nothing either: wait for the answer
            // (the list shows a skeleton from its first render until then).
            $this->waitForList($widget);
        }

        try {
            $this->waitUntil(
                fn (): bool => $expected === (null !== $this->findListItem($widget, $name)),
                'The list did not change',
                self::EXPECTATION_TIMEOUT,
            );
        } catch (\RuntimeException) {
            return !$expected;
        }

        return $expected;
    }

    public function getGroupOfEntry(string $panel, string $name): ?string
    {
        // The tree is rendered as a flat list: an entry belongs to the group node before it.
        $group = $this->getListItem($this->panel->getWidget($panel), $panel, $name)->find('xpath', sprintf(
            'preceding-sibling::*[starts-with(@data-testid, "%s")][1]',
            self::LIST_GROUP_PREFIX,
        ));

        return $group?->getAttribute('data-coreshop-name');
    }

    public function reloadList(string $panel): void
    {
        $widget = $this->panel->getWidget($panel);

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-list-reload'), $widget));
        $this->waitForList($widget);
    }

    public function openEntry(string $panel, string $name): void
    {
        $widget = $this->panel->getWidget($panel);
        $item = $this->getListItem($widget, $panel, $name);
        $id = substr((string) $item->getAttribute('data-testid'), strlen(self::LIST_ITEM_PREFIX));

        $this->clickWhenReady($this->waitForVisible('css', '.ant-tree-title__btn', $item));

        $this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-entity-id="%s"]', $this->testId('coreshop-entity-detail'), $id),
            $widget,
        );
        $this->getDetail();
    }

    public function hasOpenTab(string $panel, string $title, ?bool $expected = null): bool
    {
        $widget = $this->panel->getWidget($panel);
        $xpath = $this->tabXpath($title);

        if (null === $expected) {
            return $this->hasVisible('xpath', $xpath, $widget);
        }

        try {
            $this->waitUntil(
                fn (): bool => $expected === $this->hasVisible('xpath', $xpath, $widget),
                'The tabs did not change',
                self::EXPECTATION_TIMEOUT,
            );
        } catch (\RuntimeException) {
            return !$expected;
        }

        return $expected;
    }

    public function closeTab(string $panel, string $title): void
    {
        $widget = $this->panel->getWidget($panel);
        $label = $this->waitForVisible('xpath', $this->tabXpath($title), $widget);
        $dirty = 'true' === $label->getAttribute('data-coreshop-dirty');

        $this->clickWhenReady($this->waitForVisible(
            'xpath',
            sprintf('ancestor::*[%s][1]//button[%s]', $this->xpathClass('ant-tabs-tab'), $this->xpathClass('ant-tabs-tab-remove')),
            $label,
        ));

        if ($dirty) {
            $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-tab-discard')));
        }

        $this->waitUntilGone('xpath', $this->tabXpath($title), $widget);
    }

    public function saveInPanel(string $panel): bool
    {
        $widget = $this->panel->getWidget($panel);
        $button = $this->waitForVisible('css', $this->testId('coreshop-entity-save'), $widget);

        if ($button->hasAttribute('disabled')) {
            throw new \RuntimeException(sprintf('There is nothing to save: the opened entry of the %s has no unsaved changes.', $panel));
        }

        $this->clickWhenReady($button);

        return !$this->hasUnsavedChangesInPanel($panel);
    }

    public function hasUnsavedChangesInPanel(string $panel): bool
    {
        $widget = $this->panel->getWidget($panel);
        $detail = $this->waitForVisible('css', $this->testId('coreshop-entity-detail') . '[data-coreshop-loading="false"]', $widget);
        $this->waitUntilGone('css', '.ant-skeleton, .ant-spin-spinning', $detail);

        return 'true' === $detail->getAttribute('data-coreshop-dirty');
    }

    public function clickCloseOfTab(string $panel, string $title): void
    {
        $label = $this->waitForVisible('xpath', $this->tabXpath($title), $this->panel->getWidget($panel));

        $this->clickWhenReady($this->waitForVisible(
            'xpath',
            sprintf('ancestor::*[%s][1]//button[%s]', $this->xpathClass('ant-tabs-tab'), $this->xpathClass('ant-tabs-tab-remove')),
            $label,
        ));
    }

    public function activateTab(string $panel, string $title): void
    {
        $widget = $this->panel->getWidget($panel);
        $label = $this->waitForVisible('xpath', $this->tabXpath($title), $widget);
        $id = substr((string) $label->getAttribute('data-testid'), strlen(self::TAB_PREFIX));

        $this->interactUntil(
            fn () => $this->waitForVisible('xpath', $this->tabXpath($title), $widget)->click(),
            fn (): bool => $this->hasVisible('css', sprintf('%s[data-coreshop-entity-id="%s"]', $this->testId('coreshop-entity-detail'), $id), $widget),
            sprintf('The tab "%s" of the %s did not become active', $title, $panel),
        );

        $this->getDetail();
    }

    public function clickReload(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-reload')));
    }

    public function isDiscardQuestionShown(): bool
    {
        return $this->hasVisible('css', $this->discardQuestionButtons());
    }

    public function answerDiscardQuestion(bool $discard): void
    {
        $button = $this->waitForVisible('css', $discard
            ? implode(', ', [$this->testId('coreshop-entity-tab-discard'), $this->testId('coreshop-entity-reload-confirm')])
            : implode(', ', [$this->testId('coreshop-entity-tab-keep'), $this->testId('coreshop-entity-reload-cancel')]));

        $this->clickWhenReady($button);
        $this->waitUntilGone('css', $this->discardQuestionButtons());
    }

    public function dragEntryOntoGroup(string $panel, string $name, string $group): void
    {
        $widget = $this->panel->getWidget($panel);
        $source = $this->waitForVisible('css', '.ant-tree-title__btn', $this->getListItem($widget, $panel, $name));
        $target = $this->waitForVisible('css', '.ant-tree-title__btn', $this->waitForVisible('xpath', sprintf(
            './/*[starts-with(@data-testid, "%s")][@data-coreshop-name=%s]',
            self::LIST_GROUP_PREFIX,
            $this->xpathLiteral($group),
        ), $widget));

        $this->dragAndDrop($source, $target);
    }

    public function dragEntryOntoField(string $panel, string $name, string $targetPanel, string $field): void
    {
        $source = $this->waitForVisible('css', '.ant-tree-title__btn', $this->getListItem($this->panel->getWidget($panel), $panel, $name));
        $target = $this->waitForVisible(
            'css',
            '.ant-select',
            $this->waitForVisible('css', $this->testId('coreshop-field-' . $field), $this->panel->getWidget($targetPanel)),
        );

        $this->dragAndDrop($source, $target);
    }

    private function discardQuestionButtons(): string
    {
        return implode(', ', [$this->testId('coreshop-entity-tab-keep'), $this->testId('coreshop-entity-reload-cancel')]);
    }

    public function deleteEntry(string $panel, string $name): void
    {
        $widget = $this->panel->getWidget($panel);

        // The context menu is a portal; the menu key of the action ends its data-menu-id.
        $deleteAction = '.ant-dropdown-menu-item[data-menu-id$="-coreshop-entity-list-delete"]';

        // With a fast web server the first right click right after the panel has loaded can get
        // lost (seen for currencies and zones: the entry gets highlighted, the context menu stays
        // closed).
        $this->interactUntil(
            fn () => $this->waitForVisible('css', '.ant-tree-title__btn', $this->getListItem($widget, $panel, $name))->rightClick(),
            fn (): bool => $this->hasVisible('css', $deleteAction),
            sprintf('The context menu of "%s" in the %s did not open', $name, $panel),
        );

        $this->clickWhenReady($this->waitForVisible('css', $deleteAction));

        // Deleting fails with a message that disappears again, so look out for it while waiting.
        $errors = [];

        $this->waitUntil(
            function () use ($widget, $name, &$errors): bool {
                $errors = $this->visibleErrors();

                return [] !== $errors || null === $this->findListItem($widget, $name);
            },
            sprintf('"%s" did not disappear from the %s after deleting it', $name, $panel),
        );

        if ([] !== $errors) {
            throw new \RuntimeException(sprintf(
                'Deleting "%s" in the %s failed: "%s".',
                $name,
                $panel,
                implode('", "', $errors),
            ));
        }
    }

    public function getDetail(): NodeElement
    {
        $detail = $this->waitForVisible(
            'css',
            $this->testId('coreshop-entity-detail') . '[data-coreshop-loading="false"]',
        );

        // Schema driven forms fetch their schema after the entry itself.
        $this->waitUntilGone('css', '.ant-skeleton, .ant-spin-spinning', $detail);

        return $detail;
    }

    public function hasUnsavedChanges(): bool
    {
        return 'true' === $this->getDetail()->getAttribute('data-coreshop-dirty');
    }

    public function save(): bool
    {
        $button = $this->waitForVisible('css', $this->testId('coreshop-entity-save'));

        if ($button->hasAttribute('disabled')) {
            throw new \RuntimeException('There is nothing to save: the opened entry has no unsaved changes.');
        }

        // The click handler marks the entry as loading before the click returns, and the detail
        // view only comes back (with or without unsaved changes) once the request has finished.
        $this->clickWhenReady($button);

        return !$this->hasUnsavedChanges();
    }

    public function reload(): void
    {
        $dirty = $this->hasUnsavedChanges();

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-reload')));

        if ($dirty) {
            $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-entity-reload-confirm')));
        }

        $this->waitUntil(
            fn (): bool => !$this->hasUnsavedChanges(),
            'The opened entry did not reload',
        );
    }

    public function switchLocale(string $locale): void
    {
        $select = $this->waitForVisible('css', $this->testId('coreshop-entity-locale'));

        if (strtoupper($locale) !== $this->getLocale()) {
            $this->chooseSelectOption($select, strtoupper($locale));
        }

        $detail = $this->getDetail();

        $this->waitUntil(
            function () use ($detail, $locale): bool {
                foreach ($detail->findAll('css', '[data-coreshop-locale]') as $field) {
                    if ($locale !== $field->getAttribute('data-coreshop-locale')) {
                        return false;
                    }
                }

                return true;
            },
            sprintf('The localized fields did not switch to "%s"', $locale),
        );
    }

    public function getLocale(): string
    {
        return implode('', $this->getSelectedOptions($this->waitForVisible('css', $this->testId('coreshop-entity-locale'))));
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    /**
     * Waits until the list has loaded, makes sure every group is expanded (entries of a
     * collapsed group are not in the DOM) and looks for the entry.
     */
    private function findListItem(NodeElement $widget, string $name): ?NodeElement
    {
        $this->waitForList($widget);
        $this->expandGroups($widget);

        foreach ($widget->findAll('xpath', sprintf(
            './/*[starts-with(@data-testid, "%s")][@data-coreshop-name=%s]',
            self::LIST_ITEM_PREFIX,
            $this->xpathLiteral($name),
        )) as $item) {
            if ($item->isVisible()) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Expanding is animated: while it runs, the entries of the group are temporary nodes that
     * get replaced by the real ones afterwards, and a click on them is lost. The tree is only
     * usable again once those are gone.
     */
    private function expandGroups(NodeElement $widget): void
    {
        $closedGroups = sprintf('[data-testid^="%s"].ant-tree-treenode-switcher-close', self::LIST_GROUP_PREFIX);

        $this->waitUntil(
            function () use ($widget, $closedGroups): bool {
                $expanding = false;

                foreach ($widget->findAll('css', $closedGroups) as $group) {
                    $switcher = $group->find('css', '.ant-tree-switcher');

                    if (null !== $switcher && $switcher->isVisible()) {
                        $switcher->click();
                        $expanding = true;
                    }
                }

                return !$expanding && !$this->hasVisible('css', '.ant-tree-treenode-motion', $widget);
            },
            'The groups of the list did not expand',
            self::EXPECTATION_TIMEOUT,
        );
    }

    private function getListItem(NodeElement $widget, string $panel, string $name): NodeElement
    {
        $item = null;

        $this->waitUntil(
            function () use ($widget, $name, &$item): bool {
                $item = $this->findListItem($widget, $name);

                return null !== $item;
            },
            sprintf('The %s does not list "%s"', $panel, $name),
            self::EXPECTATION_TIMEOUT,
        );

        /** @var NodeElement $item */
        return $item;
    }

    private function waitForList(NodeElement $widget): void
    {
        $this->waitForVisible('css', $this->testId('coreshop-entity-list-reload'), $widget);
        $this->waitUntilGone('css', '.ant-skeleton', $widget);
    }

    private function tabXpath(string $title): string
    {
        return sprintf(
            './/*[starts-with(@data-testid, "%s")][@data-coreshop-name=%s]',
            self::TAB_PREFIX,
            $this->xpathLiteral($title),
        );
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(EntityManagerElement::class, 'CoreShop\Behat\Element\Studio\EntityManagerElement');
