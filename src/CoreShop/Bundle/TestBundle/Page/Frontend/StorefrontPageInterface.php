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

/**
 * Any page of the storefront: opened by route name or path, checked by its HTTP status, the
 * route the layout prints (`data-test-page`) and its test elements.
 */
interface StorefrontPageInterface extends FrontendPageInterface
{
    /**
     * Opens a route of the storefront (`_locale` defaults to `en`) and waits for the page.
     *
     * @param array<string, mixed> $parameters
     */
    public function openRoute(string $route, array $parameters = []): void;

    /**
     * Opens a path below the front controller (`/en/shop/t-shirt`) or an absolute URL.
     */
    public function openPath(string $path): void;

    /**
     * Opens a path below the front controller on another host of the same web server (`127.0.0.1` instead of
     * `localhost`): a Pimcore site with that domain, a store resolved by the host. The browser keeps separate cookies
     * per host.
     */
    public function openPathOnHost(string $path, string $host): void;

    /**
     * @param array<string, mixed> $parameters
     */
    public function generatePath(string $route, array $parameters = []): string;

    /**
     * HTTP status of the current document (the last response of a redirect chain).
     */
    public function getResponseStatus(): ?int;

    /**
     * Route of the current page (`data-test-page` of the layout), null for pages without the
     * storefront layout (error pages).
     */
    public function getCurrentRoute(): ?string;

    public function getCurrentPath(): string;

    /**
     * The text the visitor sees (`innerText` of the body: visible elements only, whitespace collapsed, no-break
     * spaces as spaces).
     */
    public function getVisibleText(): string;

    /**
     * Whether the page has an element with the test attribute (`data-test-<name>`, with the
     * value when one is given), waiting a moment for it.
     */
    public function hasTestElement(string $name, ?string $value = null): bool;

    public function countTestElements(string $name, ?string $value = null): int;

    /**
     * Title and the first lines of the text of the page, for failure messages.
     */
    public function describe(): string;

    /**
     * The title of the document (`<title>`).
     */
    public function getTitle(): string;

    /**
     * The content of the `<meta name="...">` (or `property`) tag, null when there is none.
     */
    public function getMeta(string $name): ?string;

    /**
     * Sends a request from the browser (same origin, with the session cookie), like a link or a form of
     * another page would; the page stays where it is. Redirects are followed.
     *
     * @param array<string, string> $formData sent as `application/x-www-form-urlencoded` (POST)
     *
     * @return array{status: int, url: string, redirected: bool, headers: array<string, string>} the last response
     *                                                                                          (header names in lower case)
     */
    public function sendRequest(string $method, string $path, array $formData = []): array;

    /**
     * Whether the browser shows a page of the storefront (a fresh browser shows none and cannot send requests or
     * hold cookies of the storefront yet).
     */
    public function showsAPage(): bool;

    /**
     * Posts a form of the page with its current values and the given fields replaced (Symfony
     * field paths below the form name: `list`, `items.0.quantity`; an empty value for a submit
     * button sends it as clicked), without the browser's validation and without leaving the page.
     *
     * @param array<string, string> $values
     *
     * @return array{status: int, url: string, redirected: bool, headers: array<string, string>}
     */
    public function postFormDirectly(string $formName, array $values): array;

    /**
     * The CSRF token of a Symfony form of the page (`<form name>[_token]`), null without one.
     */
    public function getFormToken(string $formName): ?string;

    /**
     * The CSRF token the page renders for an action form (`data-test-csrf-token="<token id>"`, e.g.
     * `coreshop_cart_remove`), null without one.
     */
    public function getCsrfToken(string $tokenId): ?string;

    /**
     * Continues in another browser session: keeps the cookies of the current one under its name
     * (the session of the scenario's start is "main") and restores the cookies of `$name` (none for
     * a new session: a new visitor).
     */
    public function switchBrowserSession(string $name): void;

    public function getBrowserSessionName(): string;

    /**
     * Names of the cookies the browser holds for the storefront (`MOCKSESSID`, `APP_CORESHOP_REMEMBER_ME`, ...).
     *
     * @return list<string>
     */
    public function getCookieNames(): array;

    /**
     * Deletes one cookie of the storefront, e.g. the session cookie to act like a browser that was closed and
     * keeps only its persistent cookies.
     */
    public function deleteCookie(string $name): void;

    /**
     * Sets a cookie of the storefront (path "/", for the host of the current page; a fresh browser opens the
     * storefront first).
     */
    public function setCookie(string $name, string $value): void;

    /**
     * The calls of the page to Google's tags and other trackers, in the order made: `window.dataLayer` (gtag()
     * calls as "gtag event view_item", pushed objects as "dataLayer <event>" or "dataLayer <keys>"), the queue of
     * analytics.js (`ga.q`: "ga ec:setAction detail") and of Matomo (`_paq`: "_paq trackEcommerceOrder"); `data`
     * is the JSON of the call.
     *
     * @return list<array{call: string, data: string}>
     */
    public function getTrackedCalls(): array;

    /**
     * Problems of basic accessibility in the current page: no `lang` on `<html>`, images without `alt`, form fields
     * (except hidden ones and buttons) without a label (`<label for>`, a surrounding `<label>`, `aria-label`,
     * `aria-labelledby` or `title`).
     *
     * @return list<string>
     */
    public function getAccessibilityProblems(): array;

    /**
     * Resizes the browser window (CSS pixels), e.g. to the size of a phone.
     */
    public function resizeWindow(int $width, int $height): void;

    /**
     * Forgets the cookies of other browser sessions (a new scenario starts in "main").
     */
    public function resetBrowserSessions(): void;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StorefrontPageInterface::class, 'CoreShop\Behat\Page\Frontend\StorefrontPageInterface');
