<?php

declare(strict_types=1);

/*
 * CoreShop
 *
 * This source file is available under two different licenses:
 *  - GNU General Public License version 3 (GPLv3)
 *  - CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    https://www.coreshop.com/license     GPLv3 and CCL
 *
 */

namespace CoreShop\Bundle\TestBundle\Service;

use Behat\Mink\Session;

abstract class DriverHelper
{
    public static function waitForPageToLoad(Session $session): void
    {
        $session->wait(1000, "document.readyState === 'complete'"); // Session::wait() on purpose, see waitFor()
    }

    /**
     * Runs an action that loads another page (a click on a link, the submit button of a form) and waits until the
     * new document has loaded.
     *
     * Waiting for document.readyState alone is not enough: right after the click the OLD document is still there
     * and complete, and the next lookup would find (or miss) elements on the page that is just being left. The old
     * document is therefore marked before the action, and the wait ends once a document without the mark is
     * complete. An action that does not navigate returns false after the timeout (ms).
     */
    public static function waitForNavigation(Session $session, callable $action, int $timeout = 10000): bool
    {
        $session->executeScript('window.__coreshopBehatPreviousDocument = true;');

        $action();

        $end = microtime(true) + $timeout / 1000;

        while (true) {
            try {
                if ($session->evaluateScript("return !window.__coreshopBehatPreviousDocument && document.readyState === 'complete';")) {
                    return true;
                }
            } catch (\Throwable) {
                // The document is being replaced.
            }

            if (microtime(true) >= $end) {
                return false;
            }

            usleep(50000);
        }
    }

    /**
     * Polls a JavaScript condition every 50 ms until it is true or the timeout (ms) has passed.
     *
     * Unlike Session::wait() of the Panther driver, which sleeps 100 ms after EVERY evaluation, the condition
     * true at the first check costs a single round trip: the page objects wait for the page before every
     * element lookup, so this runs many times per step.
     */
    public static function waitFor(Session $session, int $timeout, string $condition): bool
    {
        $end = microtime(true) + $timeout / 1000;

        while (true) {
            if ($session->evaluateScript('return ' . $condition . ';')) {
                return true;
            }

            if (microtime(true) >= $end) {
                return false;
            }

            usleep(50000);
        }
    }
}
