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

namespace CoreShop\Bundle\TestBundle\Page\Studio;

use Behat\Mink\Driver\PantherDriver;
use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\Element;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverElement;
use Facebook\WebDriver\WebDriverKeys;

/**
 * Pimcore Studio renders asynchronously (React, lazy loaded bundles, animated flyouts), so
 * nothing can be expected to be there right after an interaction. These helpers poll for
 * elements and retry clicks until Studio has caught up.
 *
 * Elements are located by `data-testid` wherever Studio or CoreShop provide one.
 */
trait StudioInteractionTrait
{
    /**
     * Booting Studio (loading the bundles, the user, the perspective and the CoreShop menu) can
     * take a while on a cold CI runner.
     */
    protected int $studioTimeout = 60;

    abstract protected function getSession(): Session;

    abstract protected function getDocument(): DocumentElement;

    protected function testId(string $testId): string
    {
        return sprintf('[data-testid="%s"]', $testId);
    }

    protected function waitForVisible(string $selector, string $locator, ?Element $scope = null, ?int $timeout = null): NodeElement
    {
        $scope ??= $this->getDocument();
        $found = null;

        $this->waitUntil(
            static function () use ($scope, $selector, $locator, &$found): bool {
                foreach ($scope->findAll($selector, $locator) as $element) {
                    if ($element->isVisible()) {
                        $found = $element;

                        return true;
                    }
                }

                return false;
            },
            sprintf('Element "%s" (%s) did not become visible', $locator, $selector),
            $timeout,
        );

        /** @var NodeElement $found */
        return $found;
    }

    protected function hasVisible(string $selector, string $locator, ?Element $scope = null): bool
    {
        return null !== $this->findVisible($selector, $locator, $scope);
    }

    /**
     * The first visible element that matches, without waiting for one.
     */
    protected function findVisible(string $selector, string $locator, ?Element $scope = null): ?NodeElement
    {
        $scope ??= $this->getDocument();

        foreach ($scope->findAll($selector, $locator) as $element) {
            try {
                if ($element->isVisible()) {
                    return $element;
                }
            } catch (\Throwable) {
                // The element got detached while React re-rendered.
            }
        }

        return null;
    }

    /**
     * Performs an interaction until it has had its effect, for interactions that can get lost.
     *
     * WebDriver reports a click as done as soon as the browser has dispatched it. When the
     * component under the pointer is rendered anew at that moment (a list that has just been
     * loaded, a dialog that is still opening), React never sees the click: nothing happens and
     * nothing fails. A user would simply click again — so does this helper: it performs the
     * interaction, waits up to `$retryAfter` seconds for the effect and repeats the interaction
     * while the effect is still missing. The effect is checked before every repetition, so an
     * interaction that worked is never repeated. The overall timeout stays the usual one.
     *
     * @param callable(): void $interact performs the interaction, locating its element anew
     * @param callable(): bool $hasEffect
     */
    protected function interactUntil(callable $interact, callable $hasEffect, string $message, ?int $timeout = null, float $retryAfter = 2.0): void
    {
        $nextAttempt = 0.0;
        $lastError = null;

        $this->waitUntil(
            static function () use ($interact, $hasEffect, $retryAfter, &$nextAttempt, &$lastError): bool {
                if ($hasEffect()) {
                    return true;
                }

                if (microtime(true) >= $nextAttempt) {
                    $nextAttempt = microtime(true) + $retryAfter;

                    try {
                        $interact();
                    } catch (\Throwable $exception) {
                        // Covered or re-rendered: try again with the next attempt.
                        $lastError = $exception;
                        $nextAttempt = 0.0;
                    }
                }

                return false;
            },
            $message,
            $timeout,
            static fn () => $lastError,
        );
    }

    /**
     * Clicks an element, retrying while it is still covered by an animation or re-rendered.
     */
    protected function clickWhenReady(NodeElement $element, ?int $timeout = null): void
    {
        $lastError = null;

        $this->waitUntil(
            static function () use ($element, &$lastError): bool {
                try {
                    $element->click();

                    return true;
                } catch (\Throwable $exception) {
                    $lastError = $exception;

                    return false;
                }
            },
            sprintf('Could not click element "%s"', $element->getXpath()),
            $timeout,
            static fn () => $lastError,
        );
    }

    /**
     * @param callable(): bool                $condition
     * @param (callable(): ?\Throwable)|null  $previous
     */
    protected function waitUntil(callable $condition, string $message, ?int $timeout = null, ?callable $previous = null): void
    {
        $end = microtime(true) + ($timeout ?? $this->studioTimeout);

        do {
            try {
                if ($condition()) {
                    return;
                }
            } catch (\Throwable) {
                // Stale elements are expected while React re-renders, try again.
            }

            usleep(50000);
        } while (microtime(true) < $end);

        throw new \RuntimeException(
            sprintf('%s within %d seconds.%s', $message, $timeout ?? $this->studioTimeout, $this->describeOverlays()),
            0,
            null !== $previous ? $previous() : null,
        );
    }

    /**
     * Waits until no element matching the selector is visible (any more).
     */
    protected function waitUntilGone(string $selector, string $locator, ?Element $scope = null, ?int $timeout = null): void
    {
        $this->waitUntil(
            fn (): bool => !$this->hasVisible($selector, $locator, $scope),
            sprintf('Element "%s" (%s) did not disappear', $locator, $selector),
            $timeout,
        );
    }

    /**
     * The WebDriver element behind a Mink node, for what Mink has no API for (real key strokes,
     * scripts that get the element as argument).
     */
    protected function webElement(NodeElement $element): WebDriverElement
    {
        return $this->getWebDriver()->findElement(WebDriverBy::xpath($element->getXpath()));
    }

    /**
     * Runs a script with the element as `arguments[0]` and returns its result.
     */
    protected function executeOn(NodeElement $element, string $script, mixed ...$arguments): mixed
    {
        return $this->getWebDriver()->executeScript($script, [$this->webElement($element), ...$arguments]);
    }

    /**
     * The WebDriver session of the browser, the Studio scenarios run with the Panther driver.
     */
    protected function getWebDriver(): RemoteWebDriver
    {
        $driver = $this->getSession()->getDriver();

        if (!$driver instanceof PantherDriver) {
            throw new \LogicException(sprintf('The Studio scenarios need the Panther driver, the session uses "%s".', $driver::class));
        }

        $webDriver = $driver->getClient()->getWebDriver();

        if (!$webDriver instanceof RemoteWebDriver) {
            throw new \LogicException(sprintf('Expected a remote WebDriver session, got "%s".', $webDriver::class));
        }

        return $webDriver;
    }

    /**
     * Drags one element onto another with the browser's own input pipeline.
     *
     * Studio's drag and drop is native HTML5 drag and drop (`draggable`, dataTransfer), which
     * WebDriver's pointer actions do not start in Chrome. The DevTools protocol does: with drags
     * intercepted (`Input.setInterceptDrags`), a real mouse press and move on the source starts the
     * drag (the page gets a trusted `dragstart`, Studio publishes the drag info), and
     * `Input.dispatchDragEvent` moves it over the target and drops it there (trusted `dragenter`,
     * `dragover`, `drop`). Nothing is dispatched from JavaScript.
     */
    protected function dragAndDrop(NodeElement $source, NodeElement $target): void
    {
        $devTools = new ChromeDevToolsDriver($this->getWebDriver());
        $center = fn (NodeElement $element): array => array_map('floatval', (array) $this->executeOn(
            $element,
            'arguments[0].scrollIntoView({ block: "center" }); const r = arguments[0].getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2];',
        ));

        // Studio publishes what is dragged as a window event 50 ms after dragstart; drops before
        // that are ignored by its drop targets.
        $this->getWebDriver()->executeScript(
            'window.__coreshopDragInfo = null; window.addEventListener("studioui:draggable:change-drag-info", (e) => { if (e.detail) { window.__coreshopDragInfo = e.detail; } });',
        );

        [$sourceX, $sourceY] = $center($source);
        [$targetX, $targetY] = $center($target);
        $mouse = static fn (string $type, float $x, float $y): array => ['type' => $type, 'x' => $x, 'y' => $y, 'button' => 'left', 'buttons' => 'mouseReleased' === $type ? 0 : 1, 'clickCount' => 1];

        $devTools->execute('Input.setInterceptDrags', ['enabled' => true]);

        try {
            $devTools->execute('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $sourceX, 'y' => $sourceY]);
            $devTools->execute('Input.dispatchMouseEvent', $mouse('mousePressed', $sourceX, $sourceY));

            for ($step = 1; $step <= 5; ++$step) {
                $devTools->execute('Input.dispatchMouseEvent', $mouse('mouseMoved', $sourceX + 3 * $step, $sourceY + 3 * $step));
            }

            $this->waitUntil(
                fn (): bool => null !== $this->getWebDriver()->executeScript('return window.__coreshopDragInfo;'),
                'The browser did not start dragging the element',
            );

            $data = ['items' => [], 'dragOperationsMask' => 1 | 2 | 16];

            foreach (['dragEnter', 'dragOver', 'drop'] as $type) {
                $devTools->execute('Input.dispatchDragEvent', ['type' => $type, 'x' => $targetX, 'y' => $targetY, 'data' => $data]);
            }

            $devTools->execute('Input.dispatchMouseEvent', $mouse('mouseReleased', $targetX, $targetY));
        } finally {
            $devTools->execute('Input.setInterceptDrags', ['enabled' => false]);
        }
    }

    /**
     * Presses the left mouse button at one point of the viewport, moves to another in steps and
     * releases it there, through the DevTools protocol (real input events of the browser).
     *
     * @param array{0: float, 1: float} $from
     * @param array{0: float, 1: float} $to
     */
    protected function mouseDrag(array $from, array $to, int $steps = 10): void
    {
        $devTools = new ChromeDevToolsDriver($this->getWebDriver());
        $event = static fn (string $type, float $x, float $y): array => ['type' => $type, 'x' => $x, 'y' => $y, 'button' => 'left', 'buttons' => 'mouseReleased' === $type ? 0 : 1, 'clickCount' => 1];

        $devTools->execute('Input.dispatchMouseEvent', ['type' => 'mouseMoved', 'x' => $from[0], 'y' => $from[1]]);
        $devTools->execute('Input.dispatchMouseEvent', $event('mousePressed', $from[0], $from[1]));

        for ($step = 1; $step <= $steps; ++$step) {
            $devTools->execute('Input.dispatchMouseEvent', $event(
                'mouseMoved',
                $from[0] + ($to[0] - $from[0]) * $step / $steps,
                $from[1] + ($to[1] - $from[1]) * $step / $steps,
            ));
        }

        $devTools->execute('Input.dispatchMouseEvent', $event('mouseReleased', $to[0], $to[1]));
    }

    /**
     * Replaces the content of an input or textarea with real key strokes.
     *
     * React keeps its own copy of an input's value: WebDriver's "clear" (and Mink's setValue(),
     * which uses it) empties the DOM node without React noticing, so the old value would come
     * back with the next render. Selecting the content and typing over it goes through the same
     * events as a user.
     */
    protected function typeInto(NodeElement $input, string $value): void
    {
        $type = function () use ($input, $value): void {
            $this->executeOn($input, 'arguments[0].focus(); arguments[0].select();');
            $this->webElement($input)->sendKeys(WebDriverKeys::BACKSPACE . $value);
        };

        $type();

        if ('' === $value) {
            return;
        }

        // Key strokes sent while the input is rendered anew (a dialog that is still opening) can
        // get lost entirely. The value may legitimately be shown formatted, so only an input that
        // stayed empty is typed into again.
        try {
            $this->interactUntil(
                $type,
                fn (): bool => '' !== (string) $this->executeOn($input, 'return arguments[0].value;'),
                'The input stayed empty',
                5,
                1.0,
            );
        } catch (\RuntimeException) {
            // Reported by the step that checks the outcome.
        }
    }

    /**
     * Opens the dropdown of an Ant Design Select and returns it. The options are rendered into
     * a portal at the end of the document; the listbox id links a dropdown to its select.
     */
    protected function openSelectDropdown(NodeElement $select): NodeElement
    {
        $listId = (string) $this->getSelectSearchInput($select)->getAttribute('aria-controls');
        $xpath = sprintf(
            '//div[%s][not(contains(@class, "ant-select-dropdown-hidden"))][.//*[@id=%s]]',
            $this->xpathClass('ant-select-dropdown'),
            $this->xpathLiteral($listId),
        );

        if (!$this->hasVisible('xpath', $xpath)) {
            $this->clickWhenReady($this->waitForVisible('css', '.ant-select-selector', $select));
        }

        return $this->waitForVisible('xpath', $xpath);
    }

    /**
     * Picks an option of an Ant Design Select by its label, the way a user does: open the
     * dropdown, narrow a searchable select down by typing (long lists are virtualised, only the
     * options in view exist in the DOM) and click the option.
     */
    protected function chooseSelectOption(NodeElement $select, string $label): void
    {
        $dropdown = $this->openSelectDropdown($select);
        $input = $this->getSelectSearchInput($select);
        $searchable = !$input->hasAttribute('readonly');
        $optionXpath = sprintf(
            './/div[%s][@title=%2$s or normalize-space(.)=%2$s]',
            $this->xpathClass('ant-select-item-option'),
            $this->xpathLiteral($label),
        );

        if ($searchable) {
            $this->webElement($input)->sendKeys($label);
        }

        try {
            $option = $this->waitForVisible('xpath', $optionXpath, $dropdown, $searchable ? 5 : 15);
        } catch (\RuntimeException $exception) {
            if ($searchable) {
                // Not every select searches by label: look at the unfiltered list as well.
                $this->typeInto($input, '');
            }

            try {
                $option = $this->waitForVisible('xpath', $optionXpath, $dropdown, 10);
            } catch (\RuntimeException) {
                throw new \RuntimeException(sprintf(
                    'The select has no option "%s", it offers: "%s".',
                    $label,
                    implode('", "', $this->getVisibleSelectOptions($dropdown)),
                ), 0, $exception);
            }
        }

        $this->clickWhenReady($option);

        $this->waitUntil(
            fn (): bool => in_array($label, $this->getSelectedOptions($select), true),
            sprintf('The select did not take over the option "%s"', $label),
        );

        $this->closeSelectDropdown($select);
    }

    /**
     * Labels of the options an Ant Design Select offers, all of them: long lists are virtualised
     * (only the options in view exist in the DOM), so the list is scrolled through.
     *
     * @return list<string>
     */
    protected function getSelectOptions(NodeElement $select): array
    {
        $dropdown = $this->openSelectDropdown($select);
        $options = $this->getVisibleSelectOptions($dropdown);
        $holder = $dropdown->find('css', '.rc-virtual-list-holder');

        if (null !== $holder) {
            $scrollTop = -1;

            // Scrolls by a page until the end of the list; the rendered window moves along.
            for ($page = 0; $page < 50; ++$page) {
                // The virtual list renders the new window on the scroll event, answer after the
                // browser has painted it.
                $current = (int) $this->getWebDriver()->executeAsyncScript(
                    'const holder = arguments[0], done = arguments[arguments.length - 1];'
                    . 'holder.scrollTop += holder.clientHeight;'
                    . 'requestAnimationFrame(() => requestAnimationFrame(() => done(holder.scrollTop)));',
                    [$this->webElement($holder)],
                );

                if ($current === $scrollTop) {
                    break;
                }

                $scrollTop = $current;

                foreach ($this->getVisibleSelectOptions($dropdown) as $option) {
                    if (!in_array($option, $options, true)) {
                        $options[] = $option;
                    }
                }
            }

            $this->executeOn($holder, 'arguments[0].scrollTop = 0;');
        }

        $this->closeSelectDropdown($select);

        return $options;
    }

    /**
     * Labels of the selected options of an Ant Design Select (single, multiple or tags).
     *
     * @return list<string>
     */
    protected function getSelectedOptions(NodeElement $select): array
    {
        $labels = [];

        foreach ($this->findSelectedItems($select) as $item) {
            $labels[] = $this->getSelectedItemLabel($item);
        }

        return $labels;
    }

    /**
     * Removes one selected option of a multiple Ant Design Select.
     */
    protected function removeSelectedOption(NodeElement $select, string $label): void
    {
        foreach ($this->findSelectedItems($select) as $item) {
            if ($label === $this->getSelectedItemLabel($item)) {
                $this->clickWhenReady($this->waitForVisible('css', '.ant-select-selection-item-remove', $item));
                $this->waitUntil(
                    fn (): bool => !in_array($label, $this->getSelectedOptions($select), true),
                    sprintf('The option "%s" did not get removed from the select', $label),
                );

                return;
            }
        }

        throw new \RuntimeException(sprintf(
            'The select has no selected option "%s", selected are: "%s".',
            $label,
            implode('", "', $this->getSelectedOptions($select)),
        ));
    }

    /**
     * The selected options of a select, without the "+ 2 ..." placeholder a multiple select
     * shows for the options that do not fit.
     *
     * @return list<NodeElement>
     */
    private function findSelectedItems(NodeElement $select): array
    {
        return $select->findAll('xpath', sprintf(
            './/*[%s][not(ancestor::*[%s])]',
            $this->xpathClass('ant-select-selection-item'),
            $this->xpathClass('ant-select-selection-overflow-item-rest'),
        ));
    }

    private function getSelectedItemLabel(NodeElement $item): string
    {
        $title = $item->getAttribute('title');

        return null !== $title && '' !== $title ? $title : trim($item->getText());
    }

    private function closeSelectDropdown(NodeElement $select): void
    {
        $listId = (string) $this->getSelectSearchInput($select)->getAttribute('aria-controls');
        $xpath = sprintf(
            '//div[%s][not(contains(@class, "ant-select-dropdown-hidden"))][.//*[@id=%s]]',
            $this->xpathClass('ant-select-dropdown'),
            $this->xpathLiteral($listId),
        );

        if ($this->hasVisible('xpath', $xpath)) {
            // A multiple select keeps its dropdown open, it closes when the select loses focus.
            $this->executeOn($this->getSelectSearchInput($select), 'arguments[0].blur();');
        }

        $this->waitUntilGone('xpath', $xpath);
    }

    private function getSelectSearchInput(NodeElement $select): NodeElement
    {
        $input = $select->find('css', 'input.ant-select-selection-search-input');

        if (null === $input) {
            throw new \RuntimeException('The element is not an Ant Design Select, it has no search input.');
        }

        return $input;
    }

    /**
     * @return list<string>
     */
    private function getVisibleSelectOptions(NodeElement $dropdown): array
    {
        $options = [];

        foreach ($dropdown->findAll('css', '.ant-select-item-option') as $option) {
            $title = $option->getAttribute('title');
            $options[] = null !== $title && '' !== $title ? $title : trim($option->getText());
        }

        return $options;
    }

    /**
     * The components of the tabs Studio has stored in the local storage (the layout it restores
     * after a reload).
     *
     * @return list<string>
     */
    protected function getStoredLayoutComponents(): array
    {
        /** @var list<string> $components */
        $components = $this->getWebDriver()->executeScript(<<<'JS'
            const tabs = [];
            for (let i = 0; i < window.localStorage.length; i++) {
                const key = window.localStorage.key(i);
                if (!key.includes('widget_manager_inner_model')) {
                    continue;
                }
                const visit = (node) => {
                    if (!node) {
                        return;
                    }
                    if ('tab' === node.type) {
                        tabs.push(String(node.component));
                    }
                    (node.children || []).forEach(visit);
                };
                try {
                    visit(JSON.parse(window.localStorage.getItem(key)).layout);
                } catch (e) {
                }
            }
            return tabs;
            JS);

        return $components;
    }

    /**
     * Waits until Studio has stored its current layout: it writes the layout (only the tabs a
     * widget restorer supports) 200 ms after the last change. Done when what is stored has not
     * changed for 0.6 seconds, or, with `$orWhenAllTabsStored`, as soon as it holds as many tabs
     * as the main area shows.
     *
     * Studio restores the stored layout again whenever it renders its default page anew, e.g. when
     * it follows a deep link inside the app: a deep link followed within those 200 ms gets the
     * layout from before the last change (see ObjectEditorElement::open()).
     */
    protected function waitForStoredLayout(bool $orWhenAllTabsStored = false): void
    {
        $stored = null;
        $since = microtime(true);

        $this->waitUntil(
            function () use (&$stored, &$since, $orWhenAllTabsStored): bool {
                $current = $this->getStoredLayoutComponents();

                if ($orWhenAllTabsStored && \count($current) === \count($this->getDocument()->findAll('css', '.widget-manager-inner-container .flexlayout__tab_button'))) {
                    return true;
                }

                if ($current !== $stored) {
                    $stored = $current;
                    $since = microtime(true);

                    return false;
                }

                return microtime(true) - $since >= 0.6;
            },
            'Studio did not store its layout',
        );
    }

    /**
     * Starts recording the `fetch()` requests of the page (once per document), so that a step
     * can wait for the request an interaction sends and for its answer, rather than for a
     * spinner that may come and go between two polls. See {@see countRequests()}.
     */
    protected function watchRequests(): void
    {
        $this->getWebDriver()->executeScript(<<<'JS'
            if (!window.__coreshopRequests) {
                window.__coreshopRequests = [];
                const originalFetch = window.fetch;
                window.fetch = function (input) {
                    const entry = { url: String(input && input.url ? input.url : input), done: false };
                    window.__coreshopRequests.push(entry);
                    const response = originalFetch.apply(this, arguments);
                    const finish = () => { entry.done = true; };
                    response.then(finish, finish);
                    return response;
                };
            }
            JS);
    }

    /**
     * The number of recorded requests whose address contains the given part, of all of them or
     * of those that have been answered.
     */
    protected function countRequests(string $urlPart, bool $answered = false): int
    {
        return (int) $this->getWebDriver()->executeScript(
            'return (window.__coreshopRequests || []).filter((entry) => entry.url.includes(arguments[0]) && (!arguments[1] || entry.done)).length;',
            [$urlPart, $answered],
        );
    }

    /**
     * Waits until every recorded request has been answered. Requests are recorded from the call
     * of {@see watchRequests()} on.
     */
    protected function waitUntilRequestsAnswered(?int $timeout = null): void
    {
        $this->waitUntil(
            fn (): bool => $this->countRequests('') === $this->countRequests('', true),
            'Studio still waits for the answer to a request',
            $timeout,
        );
    }

    /**
     * Holds back the `fetch()` requests of the page whose address contains the given part until
     * {@see releaseRequests()}: they are only sent on release. This keeps a component in its
     * loading state for as long as a step needs to act on it.
     */
    protected function holdRequests(string $urlPart): void
    {
        $this->getWebDriver()->executeScript(<<<'JS'
            if (!window.__coreshopHeldRequests) {
                const held = window.__coreshopHeldRequests = { parts: [], waiting: [] };
                const originalFetch = window.fetch;
                window.fetch = function (input) {
                    const url = String(input && input.url ? input.url : input);
                    if (!held.parts.some((part) => url.includes(part))) {
                        return originalFetch.apply(this, arguments);
                    }
                    const self = this;
                    const args = arguments;
                    return new Promise((resolve) => held.waiting.push(resolve))
                        .then(() => originalFetch.apply(self, args));
                };
            }
            window.__coreshopHeldRequests.parts.push(arguments[0]);
            JS, [$urlPart]);
    }

    /**
     * Sends the requests held back by {@see holdRequests()} and lets every further one through.
     */
    protected function releaseRequests(): void
    {
        $this->getWebDriver()->executeScript(<<<'JS'
            const held = window.__coreshopHeldRequests;
            if (held) {
                held.parts = [];
                held.waiting.splice(0).forEach((resolve) => resolve());
            }
            JS);
    }

    /**
     * XPath predicate that matches an element having the given CSS class.
     */
    protected function xpathClass(string $class): string
    {
        return sprintf('contains(concat(" ", normalize-space(@class), " "), " %s ")', $class);
    }

    /**
     * Texts of the errors Studio currently shows (error dialogs, messages, notifications).
     *
     * @return list<string>
     */
    protected function visibleErrors(): array
    {
        $errors = [];
        $selector = implode(', ', [
            '.ant-modal-confirm-error .ant-modal-content',
            '.ant-message-error',
            '.ant-notification-notice-error',
            '.ant-result-error',
            '.ant-alert-error',
        ]);

        foreach ($this->getDocument()->findAll('css', $selector) as $error) {
            try {
                if ($error->isVisible()) {
                    $errors[] = trim((string) preg_replace('/\s+/', ' ', $error->getText()));
                }
            } catch (\Throwable) {
                // Gone again while React re-rendered.
            }
        }

        return $errors;
    }

    /**
     * Studio reports failed API calls in a modal that covers the whole app and swallows every
     * click. When something times out, that modal usually is the actual reason.
     */
    private function describeOverlays(): string
    {
        try {
            $texts = [];

            foreach ($this->getDocument()->findAll('css', '.ant-modal-wrap .ant-modal-content, .ant-message-notice, .ant-notification-notice') as $overlay) {
                if ($overlay->isVisible()) {
                    $texts[] = trim((string) preg_replace('/\s+/', ' ', $overlay->getText()));
                }
            }

            return [] === $texts ? '' : sprintf(' Studio is showing: "%s".', implode('", "', $texts));
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Quotes a string for use in an XPath expression.
     */
    protected function xpathLiteral(string $value): string
    {
        if (!str_contains($value, "'")) {
            return sprintf("'%s'", $value);
        }

        if (!str_contains($value, '"')) {
            return sprintf('"%s"', $value);
        }

        return sprintf("concat('%s')", str_replace("'", "', \"'\", '", $value));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioInteractionTrait::class, 'CoreShop\Behat\Page\Studio\StudioInteractionTrait');
