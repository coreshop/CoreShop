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

namespace CoreShop\Bundle\TestBundle\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Service\PimcoreSecurityServiceInterface;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use Pimcore\Model\User;

final class BackendSecurityContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private PimcoreSecurityServiceInterface $securityService,
    ) {
    }

    #[Given('I am a logged in admin')]
    public function iAmLoggedInAdmin(): void
    {
        $user = new User();
        $user
            ->setName('behat-admin')
            ->setPassword('behat-admin')
            ->setAdmin(true)
            ->setCloseWarning(false)
            ->save()
        ;

        $this->securityService->logIn($user);

        $this->sharedStorage->set('user', $user);
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(BackendSecurityContext::class, 'CoreShop\Behat\Context\Setup\BackendSecurityContext');
