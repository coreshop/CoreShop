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
use CoreShop\Bundle\TestBundle\Page\Studio\AbstractStudioPage;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class ObjectEditorElement extends Element implements ObjectEditorElementInterface
{
    use StudioInteractionTrait;

    private const EDITOR_PREFIX = 'data-object-editor-';

    private const TREE_BUTTON = 'border-button-studio-data-object-tree-widget';

    private const TREE = 'element-tree-studio-data-object-tree-widget';

    /**
     * How long the editor may take to catch up with an interaction.
     */
    private const TIMEOUT = 30;

    /**
     * Studio saves objects with `PUT /pimcore-studio/api/data-objects/{id}`, the task in the body
     * tells what kind of save it is ("publish", "autoSave", ...). The toolbar gives no reliable
     * sign of a save that has finished (the success message of an earlier save may still be
     * there, an automatic save shows nothing at all), so the requests themselves are recorded:
     * when they started, when they finished and with which status. The time of the last key or
     * mouse press tells whether a save happened after the last change.
     */
    private const SAVE_TRACKER = <<<'JS'
        if (!window.__coreshopBehat) {
            const state = window.__coreshopBehat = { lastInteraction: 0, saves: [] };

            ['keydown', 'mousedown'].forEach((type) => document.addEventListener(type, () => {
                state.lastInteraction = Date.now();
            }, true));

            const original = window.fetch;

            window.fetch = async function (input, init) {
                const request = input instanceof Request ? input : null;
                const url = (request ? request.url : String(input)).split('?')[0];
                const method = (request ? request.method : ((init && init.method) || 'GET')).toUpperCase();
                let entry = null;

                if ('PUT' === method && /\/api\/data-objects\/\d+$/.test(url)) {
                    let body = '';

                    try {
                        body = request ? await request.clone().text() : String((init && init.body) || '');
                    } catch (error) {
                        // The body stays unknown, the request is recorded all the same.
                    }

                    const task = /"task"\s*:\s*"([A-Za-z]+)"/.exec(body);

                    entry = { task: task ? task[1] : null, started: Date.now(), finished: null, status: null };
                    state.saves.push(entry);
                }

                try {
                    const response = await original.apply(this, arguments);

                    if (entry) {
                        entry.status = response.status;
                        entry.finished = Date.now();
                    }

                    return response;
                } catch (error) {
                    if (entry) {
                        entry.status = 0;
                        entry.finished = Date.now();
                    }

                    throw error;
                }
            };
        }
        JS;

    private const AUTO_SAVE = 'autoSave';

    private ?int $objectId = null;

    /**
     * @var list<string>
     */
    private array $saveErrors = [];

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function open(int $id): void
    {
        $this->objectId = $id;
        $this->saveErrors = [];

        $path = sprintf('%s/data-object/%d', AbstractStudioPage::STUDIO_PATH, $id);

        if ($this->isStudioRunning() && null === $this->getDocument()->find('css', $this->testId(self::EDITOR_PREFIX . $id))) {
            // Studio is up already (the usual case right after logging in): follow the deep link
            // inside the app, the way Studio's router does for its own links. Studio's deep link
            // route opens the object exactly as on a full page load, without booting the app a
            // second time (about 2.5 seconds). An object that is open already (even in a tab in
            // the background) is loaded anew with a full page load instead, the app would only
            // bring its existing tab to the front.
            // Following a deep link renders Studio's default page anew, which restores the stored
            // layout again: wait until the tabs opened last have been stored.
            $this->waitForStoredLayout(true);
            $this->getWebDriver()->executeScript(
                'window.history.pushState({}, "", arguments[0]); window.dispatchEvent(new PopStateEvent("popstate", { state: window.history.state }));',
                [$path],
            );
        } else {
            $this->getSession()->visit(rtrim((string) $this->getParameter('base_url'), '/') . $path);
        }

        $this->waitTillLoaded();
        $this->watchRequests();
    }

    public function openThroughTree(string $path, int $id): void
    {
        $this->objectId = $id;
        $this->saveErrors = [];

        if (!$this->hasVisible('css', $this->testId(self::TREE))) {
            $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::TREE_BUTTON)));
        }

        $tree = $this->waitForVisible('css', $this->testId(self::TREE));
        $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => '' !== $segment));
        $parent = $this->waitForVisible('css', '[data-testid^="tree-node-data-object-"]', $tree, self::TIMEOUT);

        foreach ($segments as $segment) {
            $parent = $this->expandTreeNode($parent, $segment);
        }

        $this->clickWhenReady($this->waitForVisible('css', '[data-testid^="tree-node-content-main-"]', $parent, self::TIMEOUT));
        $this->waitTillLoaded();
    }

    /**
     * Whether the browser shows the booted Studio app (not the login form, not another page).
     */
    private function isStudioRunning(): bool
    {
        $path = (string) parse_url($this->getSession()->getCurrentUrl(), \PHP_URL_PATH);

        return str_starts_with($path, AbstractStudioPage::STUDIO_PATH) && $this->hasVisible('css', $this->testId('user-menu-avatar'));
    }

    public function isOpen(?int $id = null): bool
    {
        $id ??= $this->objectId;

        return null !== $id && $this->hasVisible('css', $this->testId(self::EDITOR_PREFIX . $id));
    }

    public function waitTillLoaded(): void
    {
        $editor = $this->getEditor();

        $this->waitForVisible('css', 'form.ant-form', $editor, self::TIMEOUT);
        $this->waitUntilGone('css', '.ant-skeleton, .ant-spin-spinning', $editor, self::TIMEOUT);

        $this->getWebDriver()->executeScript(self::SAVE_TRACKER);
    }

    public function getObjectId(): int
    {
        if (null === $this->objectId) {
            throw new \LogicException('No object has been opened in the object editor yet.');
        }

        return $this->objectId;
    }

    public function getEditor(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::EDITOR_PREFIX . $this->getObjectId()));
    }

    public function getToolbar(): NodeElement
    {
        return $this->waitForVisible('css', '.tabs-toolbar-layout__toolbar', $this->getEditor(), self::TIMEOUT);
    }

    public function openTab(string $key): NodeElement
    {
        $tab = $this->getEditorTab($key);

        if ('true' !== $tab->getAttribute('aria-selected')) {
            $this->clickWhenReady($tab);

            $this->waitUntil(
                fn (): bool => 'true' === $this->getEditorTab($key)->getAttribute('aria-selected'),
                sprintf('The tab "%s" of the object editor did not open', $key),
                self::TIMEOUT,
            );
        }

        $pane = $this->waitForVisible(
            'xpath',
            sprintf('//*[@id=%s]', $this->xpathLiteral((string) $this->getEditorTab($key)->getAttribute('aria-controls'))),
            null,
            self::TIMEOUT,
        );

        $this->waitUntilGone('css', '.ant-skeleton, .ant-spin-spinning', $pane, self::TIMEOUT);

        return $pane;
    }

    public function countListedObjects(string $tab): int
    {
        $count = 0;

        foreach ($this->openTab($tab)->findAll('xpath', './/*[starts-with(@data-testid, "row-")]') as $row) {
            if (1 === preg_match('/^row-\d+$/', (string) $row->getAttribute('data-testid')) && $row->isVisible()) {
                ++$count;
            }
        }

        return $count;
    }

    public function getTabs(): array
    {
        $keys = [];

        foreach ($this->getEditor()->findAll('xpath', $this->editorTabsXpath()) as $tab) {
            $keys[] = (string) $tab->getAttribute('data-node-key');
        }

        return $keys;
    }

    public function openLayoutTab(string $title): void
    {
        $tab = $this->getLayoutTab($title);

        if ('true' === $tab->getAttribute('aria-selected')) {
            return;
        }

        $this->clickWhenReady($tab);

        $this->waitUntil(
            fn (): bool => 'true' === $this->getLayoutTab($title)->getAttribute('aria-selected'),
            sprintf('The layout tab "%s" did not open', $title),
            self::TIMEOUT,
        );
    }

    public function getLayoutTabs(): array
    {
        $titles = [];

        foreach ($this->getEditPane()->findAll('xpath', $this->layoutTabsXpath()) as $tab) {
            $titles[] = $this->textOf($tab);
        }

        return $titles;
    }

    public function hasField(string $name): bool
    {
        return null !== $this->getEditPane()->find('xpath', $this->fieldXpath($name));
    }

    public function getField(string $name): NodeElement
    {
        $xpath = $this->fieldXpath($name);
        $field = null;

        $this->waitUntil(
            function () use ($xpath, &$field): bool {
                $field = $this->getEditPane()->find('xpath', $xpath);

                if (null === $field) {
                    return false;
                }

                $this->reveal($field);

                return $field->isVisible();
            },
            sprintf('The object editor has no field "%s"', $name),
            self::TIMEOUT,
        );

        /** @var NodeElement $field */
        $this->waitUntilGone('css', '.ant-skeleton, .ant-spin-spinning', $field, self::TIMEOUT);

        return $field;
    }

    public function getFieldLabel(string $name): string
    {
        $label = $this->getField($name)->find('css', '.ant-form-item-label label');

        return null === $label ? '' : $this->textOf($label);
    }

    public function fill(string $name, string $value): void
    {
        $this->form->fill(FormElementInterface::SELF, $value, $this->getField($name));
    }

    public function getValue(string $name): string
    {
        return $this->form->getValue(FormElementInterface::SELF, $this->getField($name));
    }

    public function clearSelection(string $name): void
    {
        $select = $this->waitForVisible('css', '.ant-select', $this->getField($name), self::TIMEOUT);

        // The clear button only shows while the pointer is on the select.
        $this->getWebDriver()->action()->moveToElement($this->webElement($select))->perform();
        $this->clickWhenReady($this->waitForVisible('css', '.ant-select-clear', $select, self::TIMEOUT));

        $this->waitUntil(
            fn (): bool => '' === $this->getValue($name),
            sprintf('The selection of the object field "%s" did not get cleared', $name),
            self::TIMEOUT,
        );
    }

    public function isReadOnly(string $name): bool
    {
        $field = $this->getField($name);
        $disabled = '.ant-select-disabled, .ant-switch-disabled, .ant-checkbox-disabled, .ant-input-number-disabled, .ant-input-disabled, input[disabled], textarea[disabled]';

        if (null !== $field->find('css', $disabled)) {
            return true;
        }

        // A relation that cannot be edited keeps its (always read-only) input but loses its buttons.
        return null !== $field->find('css', $this->testId('coreshop-relation')) &&
            null === $field->find('css', '.pimcore-icon-folder-search');
    }

    public function getRenderingProblems(): array
    {
        $problems = [];

        foreach ($this->getEditPane()->findAll('css', '.ant-alert-warning, .ant-alert-error, .ant-result-error') as $problem) {
            $problems[] = $this->textOf($problem);
        }

        return $problems;
    }

    public function saveAndPublish(): bool
    {
        $this->saveErrors = [];

        $buttonXpath = sprintf('.//button[%s]', $this->xpathClass('ant-btn-primary'));
        $clicked = 0;

        $this->waitUntil(
            function () use ($buttonXpath, &$clicked): bool {
                $button = $this->getToolbar()->find('xpath', $buttonXpath);

                if (null === $button || !$button->isVisible() || $button->hasAttribute('disabled') || $button->hasClass('ant-btn-loading')) {
                    return false;
                }

                $clicked = (int) $this->getWebDriver()->executeScript('return Date.now();');
                $button->click();

                return true;
            },
            'The object could not be saved, "Save & Publish" is not available',
            self::TIMEOUT,
        );

        $status = null;

        $this->waitUntil(
            function () use ($clicked, &$status): bool {
                $status = $this->getWebDriver()->executeScript(
                    <<<'JS'
                        const save = (window.__coreshopBehat ? window.__coreshopBehat.saves : [])
                            .filter((entry) => entry.task !== arguments[1] && entry.started >= arguments[0] && null !== entry.finished)
                            .pop();

                        return save ? save.status : null;
                        JS,
                    [$clicked, self::AUTO_SAVE],
                );

                return null !== $status;
            },
            'Studio did not save the object',
            self::TIMEOUT,
        );

        if ($status >= 200 && $status < 300) {
            return true;
        }

        // The failed request is reported in a dialog.
        try {
            $this->waitUntil(
                function (): bool {
                    $this->saveErrors = $this->visibleDialogErrors();

                    return [] !== $this->saveErrors;
                },
                'Studio did not say why the object has not been saved',
                10,
            );
        } catch (\RuntimeException) {
            $this->saveErrors = [sprintf('The request to save the object failed with status %d.', (int) $status)];
        }

        return false;
    }

    public function waitForAutoSave(): bool
    {
        $status = null;

        $this->waitUntil(
            function () use (&$status): bool {
                $status = $this->getWebDriver()->executeScript(
                    <<<'JS'
                        const state = window.__coreshopBehat;

                        if (!state) {
                            return null;
                        }

                        const save = state.saves
                            .filter((entry) => entry.task === arguments[0] && entry.started >= state.lastInteraction && null !== entry.finished)
                            .pop();

                        return save ? save.status : null;
                        JS,
                    [self::AUTO_SAVE],
                );

                return null !== $status;
            },
            'Studio did not save the object automatically after the last change',
            self::TIMEOUT,
        );

        if ($status >= 200 && $status < 300) {
            return true;
        }

        $this->saveErrors = $this->visibleErrors();

        return false;
    }

    public function reload(): void
    {
        $this->saveErrors = [];

        // The form is rendered anew for the reloaded object: mark the one that is there now.
        $this->getWebDriver()->executeScript(
            'document.querySelectorAll("[data-testid=\'" + arguments[0] + "\'] form.ant-form").forEach((form) => form.setAttribute("data-behat-stale", "true"));',
            [self::EDITOR_PREFIX . $this->getObjectId()],
        );

        // Studio 2026.4.0 drops the answer of the reload when another request is under way at that
        // moment, and then shows the loading indicator forever.
        $this->watchRequests();
        $this->waitUntilRequestsAnswered(self::TIMEOUT);

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('data-object-editor-reload-button'), $this->getToolbar(), self::TIMEOUT));

        $this->waitUntil(
            function (): bool {
                // Unsaved changes have to be discarded explicitly.
                $confirm = $this->findVisible('css', $this->testId('form-modal-ok-button'))
                    ?? $this->findVisible('css', '.ant-modal-confirm-btns .ant-btn-primary, .ant-popconfirm-buttons .ant-btn-primary');

                if (null !== $confirm) {
                    $confirm->click();

                    return false;
                }

                return !$this->hasVisible('css', 'form.ant-form[data-behat-stale]', $this->getEditor()) &&
                    $this->hasVisible('css', 'form.ant-form', $this->getEditor());
            },
            'The object did not get reloaded',
            self::TIMEOUT,
        );

        $this->waitTillLoaded();
    }

    public function clickToolbarButton(string $testId): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId($testId), $this->getToolbar(), self::TIMEOUT));
    }

    public function hasToolbarButton(string $testId): bool
    {
        return $this->hasVisible('css', $this->testId($testId), $this->getToolbar());
    }

    public function getErrors(): array
    {
        return [] !== $this->saveErrors ? $this->saveErrors : $this->visibleErrors();
    }

    /**
     * A failed request is reported in a dialog. Messages are not looked at: Studio saves a draft
     * automatically while the object is edited and reports a failure of that in a message, which
     * says nothing about the save that has been asked for.
     *
     * @return list<string>
     */
    private function visibleDialogErrors(): array
    {
        $errors = [];

        foreach ($this->getDocument()->findAll('css', '.ant-modal-confirm-error .ant-modal-content, .ant-notification-notice-error') as $error) {
            try {
                if ($error->isVisible()) {
                    $errors[] = $this->textOf($error);
                }
            } catch (\Throwable) {
                // Gone again while React re-rendered.
            }
        }

        return $errors;
    }

    /**
     * The content of the "Edit" tab, whether it is the open one or not.
     */
    private function getEditPane(): NodeElement
    {
        $tab = $this->getEditorTab('edit');
        $pane = $this->getDocument()->find('xpath', sprintf('//*[@id=%s]', $this->xpathLiteral((string) $tab->getAttribute('aria-controls'))));

        if (null === $pane) {
            throw new \RuntimeException('The object editor has no "Edit" tab content.');
        }

        return $pane;
    }

    private function getEditorTab(string $key): NodeElement
    {
        $editor = $this->getEditor();
        $tab = null;

        $this->waitUntil(
            function () use ($editor, $key, &$tab): bool {
                $tab = $editor->find('xpath', sprintf('%s[@data-node-key=%s]//*[@role="tab"]', $this->editorTabsXpath(), $this->xpathLiteral($key)));

                return null !== $tab;
            },
            sprintf('The object editor has no tab "%s"', $key),
            self::TIMEOUT,
        );

        /** @var NodeElement $tab */
        return $tab;
    }

    /**
     * The tabs of the editor itself are the first tab bar of the editor, the layout tabs of the
     * class are tab bars further down.
     */
    private function editorTabsXpath(): string
    {
        return sprintf('(.//div[@role="tablist"])[1]//div[%s]', $this->xpathClass('ant-tabs-tab'));
    }

    /**
     * Tabs of the tab panels of the class layout: all tab bars of the "Edit" tab that do not
     * belong to a CoreShop field (store values, price rules, ... have tabs of their own).
     */
    private function layoutTabsXpath(): string
    {
        return './/*[@role="tab"][not(ancestor::*[starts-with(@data-testid, "coreshop-")])]';
    }

    private function getLayoutTab(string $title): NodeElement
    {
        $found = null;

        $this->waitUntil(
            function () use ($title, &$found): bool {
                foreach ($this->getEditPane()->findAll('xpath', $this->layoutTabsXpath()) as $tab) {
                    if ($title === $this->textOf($tab)) {
                        $found = $tab;

                        return true;
                    }
                }

                return false;
            },
            sprintf('The object editor has no layout tab "%s"', $title),
            self::TIMEOUT,
        );

        /** @var NodeElement $found */
        $this->revealTabPanels($found);

        return $found;
    }

    /**
     * The form item of a field. Studio gives its fields no test id, but the label of a form item
     * names the field: `for` is the name path of the field (`sku`, `localizedfields_name_en`).
     * Form items inside a CoreShop field (the settings of a price rule have a "name" and an
     * "active", too) are not fields of the object.
     */
    private function fieldXpath(string $name): string
    {
        $id = str_replace('.', '_', $name);

        return sprintf(
            './/label[@for=%s or starts-with(@for, %s)][not(ancestor::*[starts-with(@data-testid, "coreshop-")])]/ancestor::div[%s][1]',
            $this->xpathLiteral($id),
            $this->xpathLiteral(sprintf('localizedfields_%s_', $id)),
            $this->xpathClass('ant-form-item'),
        );
    }

    /**
     * Opens the layout tabs an element is on, outermost first.
     */
    private function reveal(NodeElement $element): void
    {
        if ('true' !== $this->getEditorTab('edit')->getAttribute('aria-selected')) {
            $this->openTab('edit');
        }

        $this->revealTabPanels($element);
    }

    private function revealTabPanels(NodeElement $element): void
    {
        foreach ($element->findAll('xpath', 'ancestor::div[@role="tabpanel"]') as $pane) {
            // "rc-tabs-3-panel-7" is the content of the tab "rc-tabs-3-tab-7".
            $tabId = (string) preg_replace('/-panel-(?!.*-panel-)/', '-tab-', (string) $pane->getAttribute('id'));
            $tab = $this->getDocument()->find('xpath', sprintf('//*[@id=%s]', $this->xpathLiteral($tabId)));

            if (null === $tab || 'true' === $tab->getAttribute('aria-selected')) {
                continue;
            }

            $this->clickWhenReady($tab);

            $this->waitUntil(
                static fn (): bool => 'true' === $tab->getAttribute('aria-selected'),
                sprintf('The tab "%s" did not open', $tabId),
                self::TIMEOUT,
            );
        }
    }

    /**
     * Expands a node of the data object tree and returns its child with the given key.
     */
    private function expandTreeNode(NodeElement $node, string $key): NodeElement
    {
        // The innermost tree node with that label: its ancestors (the parent, "Home") contain the
        // label as well, and the lookup through the whole tree below must not end up at them.
        $hasLabel = sprintf(
            '[.//*[starts-with(@data-testid, "tree-node-label-")][normalize-space(.)=%s]]',
            $this->xpathLiteral($key),
        );
        $childXpath = sprintf(
            './/*[starts-with(@data-testid, "tree-node-data-object-")]%1$s[not(.//*[starts-with(@data-testid, "tree-node-data-object-")]%1$s)]',
            $hasLabel,
        );
        $child = null;

        $this->waitUntil(
            function () use ($node, $childXpath, &$child): bool {
                $child = $node->find('xpath', $childXpath) ?? $this->getDocument()->find('xpath', sprintf('//*[@data-testid=%s]%s', $this->xpathLiteral(self::TREE), substr($childXpath, 1)));

                if (null !== $child && $child->isVisible()) {
                    return true;
                }

                $expander = $node->find('css', '.tree-expander, [class*="tree-expander"]');

                if (null !== $expander && $expander->isVisible()) {
                    $expander->click();
                }

                return false;
            },
            sprintf('The data object tree does not list "%s"', $key),
            self::TIMEOUT,
        );

        /** @var NodeElement $child */
        return $child;
    }

    private function textOf(NodeElement $element): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $element->getText()));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ObjectEditorElement::class, 'CoreShop\Behat\Element\Studio\ObjectEditorElement');
