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

namespace CoreShop\Bundle\TestBundle\Page\Frontend;

use Behat\Mink\Element\DocumentElement;
use Behat\Mink\Element\Element;
use Behat\Mink\Element\NodeElement;
use Behat\Mink\Session;
use CoreShop\Bundle\TestBundle\Service\DriverHelper;

/**
 * Helpers for the pages and elements of the storefront (FrontendBundle).
 *
 * The storefront renders on the server: a click on a link or a submit button loads a new
 * document, a few widgets (Bootstrap dropdowns, the address panels of the checkout, the
 * quantity spinner) are JavaScript. Two things go wrong without care:
 *
 * - right after a navigating click the OLD document is still there and complete; every lookup
 *   has to wait for the new one ({@see self::navigate()}, built on
 *   {@see DriverHelper::waitForNavigation()});
 * - an interaction that lands while a script re-renders its target (a dropdown that is still
 *   opening) has no effect and nothing fails ({@see self::interactUntil()}).
 *
 * Elements are located by the `data-test-*` attributes the templates print through
 * `coreshop_test_html_attribute()` / `coreshop_test_form_attribute()` in the `test*`
 * environments ({@see self::testAttribute()}), and form fields by their Symfony field names.
 */
trait FrontendInteractionTrait
{
    /**
     * Seconds to wait for an element or a condition. The storefront answers in well under a
     * second; the timeout only matters when a step fails (and on slow CI runners).
     */
    protected int $frontendTimeout = 10;

    abstract protected function getSession(): Session;

    abstract protected function getDocument(): DocumentElement;

    /**
     * CSS selector of a test attribute: `testAttribute('mini-cart-item', 'T-Shirt')` is
     * `[data-test-mini-cart-item="T-Shirt"]`, without a value any element carrying the attribute.
     */
    protected function testAttribute(string $name, ?string $value = null): string
    {
        if (null === $value) {
            return sprintf('[data-test-%s]', $name);
        }

        return sprintf('[data-test-%s="%s"]', $name, addcslashes($value, '"\\'));
    }

    /**
     * Polls a condition every 50 ms. Exceptions of the condition (stale elements while a page
     * is replaced) count as "not yet".
     *
     * @param callable(): bool               $condition
     * @param (callable(): ?\Throwable)|null $previous  the last error, attached to the failure
     */
    protected function waitUntil(callable $condition, string $message, ?int $timeout = null, ?callable $previous = null): void
    {
        $timeout ??= $this->frontendTimeout;
        $end = microtime(true) + $timeout;

        do {
            try {
                if ($condition()) {
                    return;
                }
            } catch (\Throwable) {
                // The document is being replaced or a script re-renders the element.
            }

            usleep(50000);
        } while (microtime(true) < $end);

        throw new \RuntimeException(
            sprintf('%s within %d seconds (on %s).', $message, $timeout, $this->describeCurrentPage()),
            0,
            null !== $previous ? $previous() : null,
        );
    }

    /**
     * The first visible element that matches, waiting for one.
     */
    protected function waitForVisible(string $css, ?Element $scope = null, ?int $timeout = null): NodeElement
    {
        $found = null;

        $this->waitUntil(
            function () use ($css, $scope, &$found): bool {
                $found = $this->findVisible($css, $scope);

                return null !== $found;
            },
            sprintf('No visible element "%s"', $css),
            $timeout,
        );

        /** @var NodeElement $found */
        return $found;
    }

    /**
     * The first visible element that matches, without waiting.
     */
    protected function findVisible(string $css, ?Element $scope = null): ?NodeElement
    {
        foreach (($scope ?? $this->getDocument())->findAll('css', $css) as $element) {
            try {
                if ($element->isVisible()) {
                    return $element;
                }
            } catch (\Throwable) {
                // Detached while looking at it.
            }
        }

        return null;
    }

    protected function hasVisible(string $css, ?Element $scope = null): bool
    {
        return null !== $this->findVisible($css, $scope);
    }

    /**
     * The first element that matches, visible or not (the contents of closed dropdowns),
     * waiting for one.
     */
    protected function waitForElement(string $css, ?Element $scope = null, ?int $timeout = null): NodeElement
    {
        $found = null;

        $this->waitUntil(
            function () use ($css, $scope, &$found): bool {
                $found = ($scope ?? $this->getDocument())->find('css', $css);

                return null !== $found;
            },
            sprintf('No element "%s"', $css),
            $timeout,
        );

        /** @var NodeElement $found */
        return $found;
    }

    /**
     * Performs an interaction until it has had its effect, for interactions that can get lost
     * (a click into a dropdown that is still opening). The interaction is repeated every
     * `$retryAfter` seconds while the effect is missing, never once it is there.
     *
     * Never use "the click did not throw" as the effect: a click can throw after it worked.
     *
     * @param callable(): void $interact  performs the interaction, locating its element anew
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
     * Runs an interaction that loads another document (a link, a submit button, a redirect
     * started by a script) and waits until the new document has loaded. Fails when no
     * navigation happens.
     *
     * @param callable(): void $action
     */
    protected function navigate(callable $action, string $description = 'The interaction'): void
    {
        if (!DriverHelper::waitForNavigation($this->getSession(), $action, $this->frontendTimeout * 1000)) {
            throw new \RuntimeException(sprintf('%s did not load another page (still on %s).', $description, $this->describeCurrentPage()));
        }
    }

    /**
     * Scrolls an element into the middle of the window: WebDriver scrolls only as far as needed,
     * which leaves elements at the bottom edge where sticky bars or the footer intercept clicks.
     *
     * The scroll has to be instant: Bootstrap 5 sets `scroll-behavior: smooth` on `:root`, and a
     * click computed while the page is still gliding lands on whatever is under the pointer
     * (seen: the submit button below a checkbox, which submitted the half filled form).
     */
    protected function scrollToCenter(NodeElement $element): void
    {
        $this->getSession()->executeScript(sprintf(
            'var el = document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue; if (el) { el.scrollIntoView({block: "center", inline: "nearest", behavior: "instant"}); }',
            json_encode($element->getXpath()),
        ));
    }

    /**
     * Checks or unchecks a checkbox, or chooses a radio, until the browser shows the state.
     */
    protected function setChecked(NodeElement $input, bool $checked): void
    {
        $this->interactUntil(
            function () use ($input, $checked): void {
                $this->scrollToCenter($input);
                'radio' === strtolower((string) $input->getAttribute('type')) ? $input->click() : ($checked ? $input->check() : $input->uncheck());
            },
            static fn (): bool => $input->isChecked() === $checked,
            sprintf('The %s "%s" could not be %s', (string) $input->getAttribute('type'), (string) $input->getAttribute('name'), $checked ? 'checked' : 'unchecked'),
        );
    }

    /**
     * Clicks an element that leads to another page and waits for it.
     */
    protected function clickAndNavigate(NodeElement $element): void
    {
        $this->scrollToCenter($element);
        $this->navigate(fn () => $this->clickWhenUncovered($element), sprintf('Clicking "%s"', trim((string) $element->getText()) ?: $element->getXpath()));
    }

    /**
     * Clicks an element, waiting while something else covers it (a flash message sliding in and out of a
     * corner of the window lies over the buttons below it for a few seconds).
     */
    protected function clickWhenUncovered(NodeElement $element): void
    {
        $end = microtime(true) + $this->frontendTimeout;

        while (true) {
            try {
                $element->click();

                return;
            } catch (\Throwable $exception) {
                if (!str_contains($exception->getMessage(), 'click intercepted') || microtime(true) >= $end) {
                    throw $exception;
                }
            }

            usleep(100000);
        }
    }

    /**
     * Replaces the value of a text input or textarea and checks that the browser has it.
     */
    protected function typeInto(NodeElement $input, string $value): void
    {
        $this->interactUntil(
            static fn () => $input->setValue($value),
            static fn (): bool => (string) $input->getValue() === $value,
            sprintf('The input "%s" did not take the value "%s"', (string) $input->getAttribute('name'), $value),
        );
    }

    /**
     * Opens a Bootstrap dropdown by its toggle and returns its menu (the next `.dropdown-menu`
     * of the toggle's parent), retrying while the click gets lost.
     */
    /**
     * Opens the collapsed Bootstrap navigation an element is hidden in (the narrow layout of a phone: the links of
     * the header and the main menu are behind a menu button): clicks the toggle that controls the collapse
     * (`aria-controls`) until the element is visible. A visible element or one outside of a collapse is returned as
     * it is.
     */
    protected function revealCollapsed(NodeElement $element): NodeElement
    {
        if ($element->isVisible()) {
            return $element;
        }

        $collapseId = $this->getSession()->evaluateScript(sprintf(
            'return (function (el) { const collapse = el ? el.closest(".collapse") : null; return collapse ? collapse.id : null; })(document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue);',
            json_encode($element->getXpath()),
        ));

        if (!is_string($collapseId) || '' === $collapseId) {
            return $element;
        }

        $toggle = $this->getDocument()->find('css', sprintf('[aria-controls="%s"]', $collapseId));

        if (null === $toggle) {
            return $element;
        }

        $this->interactUntil(
            static fn () => $toggle->click(),
            static fn (): bool => $element->isVisible(),
            sprintf('The collapsed navigation "%s" did not open', $collapseId),
        );

        return $element;
    }

    protected function openDropdown(NodeElement $toggle): NodeElement
    {
        $menu = $toggle->getParent()->find('css', '.dropdown-menu');

        if (null === $menu) {
            throw new \RuntimeException(sprintf('The dropdown "%s" has no menu.', $toggle->getXpath()));
        }

        $this->interactUntil(
            static fn () => $toggle->click(),
            static fn (): bool => $menu->isVisible(),
            'The dropdown did not open',
        );

        return $menu;
    }

    /**
     * Text content of an element, also when it is hidden (WebDriver returns the visible text
     * only, which is empty inside a closed dropdown). Whitespace is collapsed.
     */
    protected function textOf(NodeElement $element): string
    {
        $text = (string) $this->getSession()->evaluateScript(sprintf(
            'return (function (el) { return el ? el.textContent : ""; })(document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue);',
            json_encode($element->getXpath()),
        ));

        // no-break spaces (Intl formats "79,99 £" with one) read as spaces, like the reader sees them
        return trim((string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text));
    }

    /**
     * HTTP status of the current document (Navigation Timing `responseStatus`, the status of the
     * last response of a redirect chain), null when the browser does not tell.
     */
    protected function responseStatus(): ?int
    {
        $status = $this->getSession()->evaluateScript(
            "return (function () { var e = performance.getEntriesByType('navigation')[0]; return e && e.responseStatus ? e.responseStatus : null; })();",
        );

        return null === $status ? null : (int) $status;
    }

    /**
     * Route of the current page, as printed by the layout (`data-test-page`); null for pages
     * that do not use the storefront layout (error pages, redirects to other sites).
     */
    protected function currentRoute(): ?string
    {
        $main = $this->getDocument()->find('css', $this->testAttribute('page'));

        return $main?->getAttribute('data-test-page');
    }

    protected function describeCurrentPage(): string
    {
        try {
            $url = $this->getSession()->getCurrentUrl();
            $title = (string) $this->getSession()->evaluateScript('return document.title;');

            return sprintf('%s "%s"', $url, trim($title));
        } catch (\Throwable) {
            return 'an unknown page';
        }
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FrontendInteractionTrait::class, 'CoreShop\Behat\Page\Frontend\FrontendInteractionTrait');
