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

use Behat\Mink\Driver\PantherDriver;
use Behat\Mink\Exception\DriverException;
use CoreShop\Bundle\TestBundle\Service\DriverHelper;
use Facebook\WebDriver\Cookie;
use Facebook\WebDriver\WebDriver;

class StorefrontPage extends AbstractFrontendPage implements StorefrontPageInterface
{
    use FrontendInteractionTrait;

    /**
     * Cookies of the browser sessions that are not the current one, by name.
     *
     * @var array<string, list<Cookie>>
     */
    private array $browserSessions = [];

    private string $browserSession = 'main';

    public function getRouteName(): string
    {
        return 'coreshop_index';
    }

    public function openRoute(string $route, array $parameters = []): void
    {
        $this->openPath($this->generatePath($route, $parameters));
    }

    public function openPath(string $path): void
    {
        $this->getSession()->visit($this->makePathAbsolute($path));
        DriverHelper::waitForPageToLoad($this->getSession());
    }

    public function openPathOnHost(string $path, string $host): void
    {
        $url = $this->makePathAbsolute($path);
        $currentHost = (string) parse_url($url, \PHP_URL_HOST);

        $this->openPath((string) preg_replace('#^(https?://)' . preg_quote($currentHost, '#') . '#', '${1}' . $host, $url, 1));
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function generatePath(string $route, array $parameters = []): string
    {
        return $this->router->generate($route, $parameters + static::DEFAULT_URL_PARAMETERS);
    }

    public function getResponseStatus(): ?int
    {
        return $this->responseStatus();
    }

    public function getCurrentRoute(): ?string
    {
        return $this->currentRoute();
    }

    public function getCurrentPath(): string
    {
        $url = $this->getSession()->getCurrentUrl();
        $path = (string) parse_url($url, \PHP_URL_PATH);
        $query = parse_url($url, \PHP_URL_QUERY);

        $path = (string) preg_replace('#^/index(_test|_test_precision|_test_cache)?\.php#', '', $path);

        return $path . (null !== $query && false !== $query ? '?' . $query : '');
    }

    public function getVisibleText(): string
    {
        DriverHelper::waitForPageToLoad($this->getSession());

        $text = (string) $this->getSession()->evaluateScript('return document.body ? document.body.innerText : "";');

        return trim((string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $text));
    }

    public function hasTestElement(string $name, ?string $value = null): bool
    {
        try {
            $this->waitForElement($this->testAttribute($name, $value), null, 3);

            return true;
        } catch (\RuntimeException) {
            return false;
        }
    }

    public function countTestElements(string $name, ?string $value = null): int
    {
        return count($this->getDocument()->findAll('css', $this->testAttribute($name, $value)));
    }

    public function getTitle(): string
    {
        return trim((string) $this->getSession()->evaluateScript('return document.title;'));
    }

    public function getMeta(string $name): ?string
    {
        $meta = $this->getDocument()->find('css', sprintf('head meta[name="%1$s"], head meta[property="%1$s"]', addcslashes($name, '"\\')));

        return $meta?->getAttribute('content');
    }

    public function describe(): string
    {
        $text = '';

        try {
            $text = (string) $this->getSession()->evaluateScript('return document.body ? document.body.innerText : "";');
        } catch (\Throwable) {
        }

        return sprintf(
            '%s, status %s, route %s: %s',
            $this->describeCurrentPage(),
            $this->responseStatus() ?? 'unknown',
            $this->currentRoute() ?? 'none',
            mb_substr(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, 300),
        );
    }

    public function sendRequest(string $method, string $path, array $formData = []): array
    {
        $url = $this->makePathAbsolute($path);

        return $this->runRequestScript(sprintf(
            'fetch(%s, {method: %s, credentials: "same-origin", headers: {"Content-Type": "application/x-www-form-urlencoded"}, body: %s})',
            json_encode($url),
            json_encode(strtoupper($method)),
            'GET' === strtoupper($method) ? 'undefined' : json_encode(http_build_query($formData)),
        ), sprintf('%s %s', strtoupper($method), $url));
    }

    public function postFormDirectly(string $formName, array $values): array
    {
        $fields = [];

        foreach ($values as $path => $value) {
            $fields[$formName . implode('', array_map(static fn (string $part): string => '[' . $part . ']', explode('.', (string) $path)))] = $value;
        }

        // Forms of the page content win over forms of the header with the same name.
        return $this->runRequestScript(sprintf(
            '(function () {
                const forms = Array.from(document.querySelectorAll(%1$s));
                const form = forms.find((f) => f.closest("main")) || forms[0];
                if (!form) { throw new Error("There is no form " + %1$s); }
                const data = new FormData(form);
                Object.entries(%2$s).forEach(([name, value]) => data.set(name, value));
                return fetch(form.action || window.location.href, {method: "POST", credentials: "same-origin", body: new URLSearchParams(data)});
            })()',
            json_encode(sprintf('form[name="%s"]', $formName)),
            json_encode((object) $fields),
        ), sprintf('the form "%s" with %s', $formName, json_encode($values)));
    }

    public function getFormToken(string $formName): ?string
    {
        $token = $this->getSession()->evaluateScript(sprintf(
            'return (function () { const field = document.querySelector(%s); return field ? field.value : null; })();',
            json_encode(sprintf('form[name="%1$s"] input[name="%1$s[_token]"]', $formName)),
        ));

        return is_string($token) ? $token : null;
    }

    public function getCsrfToken(string $tokenId): ?string
    {
        $token = $this->getSession()->evaluateScript(sprintf(
            'return (function () { const field = document.querySelector(%s); return field ? field.value : null; })();',
            json_encode($this->testAttribute('csrf-token', $tokenId)),
        ));

        return is_string($token) ? $token : null;
    }

    public function switchBrowserSession(string $name): void
    {
        if ($name === $this->browserSession) {
            return;
        }

        $webDriver = $this->webDriver();

        // Cookies belong to the origin of the page: open the storefront once in a fresh browser.
        if (!str_starts_with($this->getSession()->getCurrentUrl(), 'http')) {
            $this->openRoute('coreshop_index');
        }

        $this->browserSessions[$this->browserSession] = $webDriver->manage()->getCookies();
        $webDriver->manage()->deleteAllCookies();

        foreach ($this->browserSessions[$name] ?? [] as $cookie) {
            $webDriver->manage()->addCookie($cookie);
        }

        unset($this->browserSessions[$name]);
        $this->browserSession = $name;
    }

    public function getBrowserSessionName(): string
    {
        return $this->browserSession;
    }

    public function getCookieNames(): array
    {
        $this->openStorefrontUnlessShown();

        return array_values(array_map(
            static fn (Cookie $cookie): string => $cookie->getName(),
            $this->webDriver()->manage()->getCookies(),
        ));
    }

    public function deleteCookie(string $name): void
    {
        $this->openStorefrontUnlessShown();
        $this->webDriver()->manage()->deleteCookieNamed($name);
    }

    public function setCookie(string $name, string $value): void
    {
        $this->openStorefrontUnlessShown();
        $this->webDriver()->manage()->addCookie(['name' => $name, 'value' => $value, 'path' => '/']);
    }

    public function getTrackedCalls(): array
    {
        DriverHelper::waitForPageToLoad($this->getSession());

        $calls = $this->getSession()->evaluateScript(<<<'JS'
            return (function () {
                const calls = [];
                const json = (value) => { try { return JSON.stringify(value); } catch (e) { return String(value); } };
                const list = (args) => Array.prototype.slice.call(args);
                const name = (prefix, args) => [prefix].concat(args.filter((arg) => typeof arg === 'string')).slice(0, 3).join(' ');
                (Array.isArray(window.dataLayer) ? window.dataLayer : []).forEach((entry) => {
                    if (Object.prototype.toString.call(entry) === '[object Arguments]') {
                        calls.push({call: name('gtag', list(entry)), data: json(list(entry))});
                    } else if (entry && typeof entry === 'object') {
                        if (undefined !== entry.event) {
                            calls.push({call: 'dataLayer ' + entry.event, data: json(entry)});
                        } else {
                            calls.push({call: 'dataLayer ' + Object.keys(entry).join(','), data: json(entry)});
                        }
                    }
                });
                ((window.ga && window.ga.q) || []).forEach((entry) => calls.push({call: name('ga', list(entry)), data: json(list(entry))}));
                (Array.isArray(window._paq) ? window._paq : []).forEach((entry) => calls.push({call: name('_paq', list(entry)), data: json(list(entry))}));
                return calls;
            })();
            JS);

        return array_values(array_map(
            static fn (array $call): array => ['call' => (string) $call['call'], 'data' => (string) $call['data']],
            is_array($calls) ? $calls : [],
        ));
    }

    public function getAccessibilityProblems(): array
    {
        DriverHelper::waitForPageToLoad($this->getSession());

        $problems = $this->getSession()->evaluateScript(<<<'JS'
            return (function () {
                const problems = [];
                const describe = (el) => el.tagName.toLowerCase()
                    + (el.id ? '#' + el.id : '')
                    + (el.getAttribute('name') ? '[name="' + el.getAttribute('name') + '"]' : '')
                    + (el.getAttribute('type') ? '[type="' + el.getAttribute('type') + '"]' : '')
                    + (el.getAttribute('src') ? '[src="' + el.getAttribute('src') + '"]' : '');
                const lang = document.documentElement.getAttribute('lang');
                if (!lang || '' === lang.trim()) {
                    problems.push('<html> has no lang attribute');
                }
                document.querySelectorAll('img').forEach((img) => {
                    if (!img.hasAttribute('alt')) {
                        problems.push(describe(img) + ' has no alt attribute');
                    }
                });
                document.querySelectorAll('input, select, textarea').forEach((field) => {
                    const type = (field.getAttribute('type') || '').toLowerCase();
                    if (['hidden', 'submit', 'button', 'reset', 'image'].includes(type)) {
                        return;
                    }
                    const labelled = (field.id && document.querySelector('label[for="' + CSS.escape(field.id) + '"]'))
                        || field.closest('label')
                        || (field.getAttribute('aria-label') || '').trim()
                        || (field.getAttribute('aria-labelledby') || '').trim()
                        || (field.getAttribute('title') || '').trim();
                    if (!labelled) {
                        problems.push(describe(field) + ' has no label');
                    }
                });
                return problems;
            })();
            JS);

        return array_values(array_map('strval', is_array($problems) ? $problems : []));
    }

    public function resizeWindow(int $width, int $height): void
    {
        $this->openStorefrontUnlessShown();
        $this->getSession()->resizeWindow($width, $height);
    }

    public function showsAPage(): bool
    {
        try {
            return str_starts_with($this->getSession()->getCurrentUrl(), 'http');
        } catch (DriverException) {
            // the browser has not been started yet
            return false;
        }
    }

    /**
     * Cookies belong to the origin of the page: a fresh browser shows no page of the storefront yet.
     */
    private function openStorefrontUnlessShown(): void
    {
        if (!$this->showsAPage()) {
            $this->openRoute('coreshop_index');
        }
    }

    public function resetBrowserSessions(): void
    {
        $this->browserSessions = [];
        $this->browserSession = 'main';
    }

    /**
     * Runs a script that returns the promise of a `fetch()` and waits for its response.
     *
     * @return array{status: int, url: string, redirected: bool, headers: array<string, string>}
     */
    private function runRequestScript(string $fetch, string $description): array
    {
        $this->getSession()->executeScript(sprintf(
            'window.__coreshopBehatRequest = null;
            Promise.resolve().then(() => %s)
                .then((response) => { window.__coreshopBehatRequest = {status: response.status, url: response.url, redirected: response.redirected, headers: Object.fromEntries(response.headers.entries())}; })
                .catch((error) => { window.__coreshopBehatRequest = {error: String(error)}; });',
            $fetch,
        ));

        $result = null;
        $this->waitUntil(
            function () use (&$result): bool {
                $result = $this->getSession()->evaluateScript('return window.__coreshopBehatRequest;');

                return is_array($result);
            },
            sprintf('The request %s got no response', $description),
        );

        // waitUntil() only returns once the closure has seen an array; this tells the type to static analysis.
        if (!is_array($result)) {
            throw new \RuntimeException(sprintf('The request %s got no response', $description));
        }

        if (isset($result['error'])) {
            throw new \RuntimeException(sprintf('The request %s failed: %s', $description, $result['error']));
        }

        return [
            'status' => (int) $result['status'],
            'url' => (string) $result['url'],
            'redirected' => (bool) $result['redirected'],
            'headers' => array_map('strval', (array) ($result['headers'] ?? [])),
        ];
    }

    private function webDriver(): WebDriver
    {
        $driver = $this->getSession()->getDriver();

        if (!$driver instanceof PantherDriver) {
            throw new \LogicException(sprintf('Browser sessions need the Panther driver, not %s.', $driver::class));
        }

        return $driver->getClient()->getWebDriver();
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StorefrontPage::class, 'CoreShop\Behat\Page\Frontend\StorefrontPage');
