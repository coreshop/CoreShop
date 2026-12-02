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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\Setup\StudioUserContext;
use CoreShop\Bundle\TestBundle\Page\Studio\DashboardPageInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\LoginPageInterface;
use Pimcore\Model\User;
use Pimcore\Tool\Authentication;
use Webmozart\Assert\Assert;

final class LoginContext implements Context
{
    use StepArgumentTrait;

    private const ADMIN_USERNAME = 'behat-studio-admin';

    private const ADMIN_PASSWORD = 'behat-studio-admin';

    public function __construct(
        private LoginPageInterface $loginPage,
        private DashboardPageInterface $dashboardPage,
    ) {
    }

    #[Given('/^there is a Pimcore Studio administrator "([^"]+)" identified by "([^"]+)"$/')]
    public function thereIsAnAdministrator(string $username, string $password): void
    {
        $user = User::getByName($username);

        if (!$user instanceof User) {
            $user = User::create([
                'parentId' => 0,
                'name' => $username,
            ]);
        }

        $user
            ->setPassword(Authentication::getPasswordHash($username, $password))
            ->setAdmin(true)
            ->setActive(true)
            ->setLanguage('en')
            ->setCloseWarning(false)
            ->save()
        ;
    }

    /**
     * Signs in with the request the login form sends and opens the app, which saves booting
     * the app a second time for the form in every scenario. The session is the real one of the
     * `pimcore_admin` firewall, nothing is faked on the server. The form itself is covered by
     * the login feature.
     */
    #[Given('I am logged in to Pimcore Studio as an administrator')]
    public function iAmLoggedInAsAdministrator(): void
    {
        $this->thereIsAnAdministrator(self::ADMIN_USERNAME, self::ADMIN_PASSWORD);

        $this->loginPage->logInThroughApi(self::ADMIN_USERNAME, self::ADMIN_PASSWORD);
        $this->dashboardPage->open();
        $this->iShouldBeLoggedIn();
    }

    /**
     * Signs in a user of {@see StudioUserContext} the same way, with its password.
     */
    #[Given('/^I am logged in to Pimcore Studio as ("[^"]+")$/')]
    public function iAmLoggedInAs(string $username): void
    {
        $this->loginPage->logInThroughApi($this->unquote($username), StudioUserContext::PASSWORD);
        $this->dashboardPage->open();
        $this->iShouldBeLoggedIn();
    }

    #[When('I want to log in to Pimcore Studio')]
    public function iWantToLogIn(): void
    {
        $this->loginPage->open();
    }

    #[When('/^I specify the Studio username as "([^"]*)"$/')]
    public function iSpecifyTheUsername(string $username): void
    {
        $this->loginPage->specifyUsername($username);
    }

    #[When('/^I specify the Studio password as "([^"]*)"$/')]
    public function iSpecifyThePassword(string $password): void
    {
        $this->loginPage->specifyPassword($password);
    }

    #[When('I log in to Pimcore Studio')]
    #[When('I try to log in to Pimcore Studio')]
    public function iLogIn(): void
    {
        $this->loginPage->logIn();
    }

    #[Then('I should be logged in to Pimcore Studio')]
    public function iShouldBeLoggedIn(): void
    {
        $this->dashboardPage->waitTillLoaded();

        Assert::true($this->dashboardPage->isLoggedIn());
    }

    #[Then('I should not be logged in to Pimcore Studio')]
    public function iShouldNotBeLoggedIn(): void
    {
        // A rejected login only shows a message, the form stays where it is.
        $this->loginPage->waitForLoginRefusal();

        Assert::true($this->loginPage->hasLoginForm());
        Assert::false($this->dashboardPage->isLoggedIn());
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(LoginContext::class, 'CoreShop\Behat\Context\Ui\Studio\LoginContext');
