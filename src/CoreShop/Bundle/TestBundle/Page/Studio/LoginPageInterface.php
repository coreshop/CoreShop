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

interface LoginPageInterface extends StudioPageInterface
{
    public function specifyUsername(string $username): void;

    public function specifyPassword(string $password): void;

    public function logIn(): void;

    /**
     * Signs in without the form: issues the login request of the form from the browser, so the
     * session ends up exactly where a form login puts it. The app still has to be opened.
     */
    public function logInThroughApi(string $username, string $password): void;

    public function hasLoginForm(): bool;

    /**
     * Waits until Studio shows that it refused the login (an error message), returns its errors.
     *
     * @return list<string>
     */
    public function waitForLoginRefusal(): array;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(LoginPageInterface::class, 'CoreShop\Behat\Page\Studio\LoginPageInterface');
