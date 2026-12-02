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

use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;

class LoginPage extends AbstractStudioPage implements LoginPageInterface
{
    /**
     * The endpoint Studio's login form posts the credentials to.
     */
    private const LOGIN_API_PATH = self::STUDIO_PATH . '/api/login';

    private const SAME_ORIGIN_DOCUMENT = '/bundles/pimcorestudioui/img/favicon.svg';

    /**
     * Playback rate of CSS animations and transitions in the browser, see accelerateBrowser().
     */
    private const DEFAULT_ANIMATION_RATE = 20;

    /**
     * Studio's AppLoader shows the app only after a fixed outro of one second
     * (`setTimeout(() => setPhase('idle'), 1000)` in app-loader.tsx). Exactly that timer is
     * started without delay; it is recognised by its delay and by its callback, which does
     * nothing but switch to the phase "idle", and only the first one of a document is touched.
     * Every other timer (messages, debounced saves, auto save) keeps its real timing.
     */
    private const BOOT_OUTRO_SHIM = <<<'JS'
        (() => {
            const original = window.setTimeout;
            const state = window.__coreshopBehatBootOutro = { shortened: 0 };

            window.setTimeout = function (handler, delay, ...args) {
                if (0 === state.shortened && 1000 === delay && 'function' === typeof handler && /^\(\)=>\{\w+\("idle"\)\}$/.test(String(handler))) {
                    state.shortened++;

                    return original.call(this, handler, 0, ...args);
                }

                return original.call(this, handler, delay, ...args);
            };
        })();
        JS;

    /**
     * @var array<string, true> WebDriver sessions that are accelerated already
     */
    private static array $acceleratedSessions = [];

    protected function getPath(): string
    {
        return '/login';
    }

    /**
     * @param array<string, mixed> $urlParameters
     */
    public function open(array $urlParameters = []): void
    {
        $this->startBrowser();

        parent::open($urlParameters);
    }

    /**
     * Test-only accelerations of the browser, through the DevTools protocol (no product code is
     * changed): CSS animations and transitions run STUDIO_BEHAT_ANIMATION_RATE times faster (20
     * by default, 1 turns it off; their end events still fire), and Studio's one second boot
     * outro is skipped (STUDIO_BEHAT_SKIP_BOOT_OUTRO=0 turns it off). Both stay in place for
     * every document of the browser, so this runs once per browser session. While the scenarios
     * are recorded as videos (BEHAT_RECORD=1) both default to off, so that the videos show the
     * real speed of the UI; the variables still override that.
     */
    private function accelerateBrowser(): void
    {
        $driver = $this->getWebDriver();
        $session = (string) $driver->getSessionID();

        if (isset(self::$acceleratedSessions[$session])) {
            return;
        }

        self::$acceleratedSessions[$session] = true;
        $devTools = new ChromeDevToolsDriver($driver);

        $recording = filter_var(getenv('BEHAT_RECORD'), \FILTER_VALIDATE_BOOL);
        $rate = false !== getenv('STUDIO_BEHAT_ANIMATION_RATE') ? (float) getenv('STUDIO_BEHAT_ANIMATION_RATE') : ($recording ? 1 : self::DEFAULT_ANIMATION_RATE);
        $skipOutro = false !== getenv('STUDIO_BEHAT_SKIP_BOOT_OUTRO') ? '0' !== getenv('STUDIO_BEHAT_SKIP_BOOT_OUTRO') : !$recording;

        if ($rate > 1) {
            $devTools->execute('Animation.enable');
            $devTools->execute('Animation.setPlaybackRate', ['playbackRate' => $rate]);
        }

        if ($skipOutro) {
            $devTools->execute('Page.enable');
            $devTools->execute('Page.addScriptToEvaluateOnNewDocument', ['source' => self::BOOT_OUTRO_SHIM]);
        }
    }

    /**
     * The session starts the browser on its first visit, the driver alone would not. A static
     * file of the Studio bundle is the cheapest document of the Studio origin.
     */
    private function startBrowser(): void
    {
        $this->getSession()->visit(rtrim((string) $this->getParameter('base_url'), '/') . self::SAME_ORIGIN_DOCUMENT);
        $this->accelerateBrowser();
    }

    public function specifyUsername(string $username): void
    {
        $this->waitForVisible('css', 'form input[name="username"]')->setValue($username);
    }

    public function specifyPassword(string $password): void
    {
        $this->waitForVisible('css', 'form input[name="password"]')->setValue($password);
    }

    /**
     * A successful login reloads the whole app, a failed one keeps the form visible.
     */
    public function logIn(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', 'form button[type="submit"]'));
    }

    /**
     * Sends the request the login form sends, without booting the app for the form first. Any
     * document of the same origin can issue it, a static file of the Studio bundle is the
     * cheapest one to load.
     */
    public function logInThroughApi(string $username, string $password): void
    {
        $this->startBrowser();

        // Studio keeps the open widgets in the local storage and writes it with a delay. Mink
        // clears the storage when the scenario starts, while the app of the previous scenario
        // is still loaded: a pending write could bring its widgets back, and Studio would
        // restore them (and load their data) before the fixtures of this scenario exist. Now
        // that no app is loaded any more, start from an empty storage for sure.
        $this->getWebDriver()->executeScript('window.localStorage.clear(); window.sessionStorage.clear();');

        $status = $this->getWebDriver()->executeAsyncScript(
            <<<'JS'
                const [url, username, password, done] = arguments;

                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, password }),
                }).then((response) => done(response.status), (error) => done(String(error)));
                JS,
            [self::LOGIN_API_PATH, $username, $password],
        );

        if (200 !== $status) {
            throw new \RuntimeException(sprintf('Logging in "%s" through the Studio API failed: %s.', $username, (string) $status));
        }
    }

    public function hasLoginForm(): bool
    {
        return $this->hasVisible('css', 'form input[name="username"]');
    }

    public function waitForLoginRefusal(): array
    {
        $errors = [];

        // A refused login answers 401 and Studio shows the error; the form stays where it is.
        $this->waitUntil(
            function () use (&$errors): bool {
                $errors = $this->visibleErrors();

                return [] !== $errors;
            },
            'Studio shows no error after the login',
        );

        return $errors;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(LoginPage::class, 'CoreShop\Behat\Page\Studio\LoginPage');
