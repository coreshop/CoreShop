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

interface DashboardPageInterface extends StudioPageInterface
{
    /**
     * Waits until Studio has booted for a logged in user.
     */
    public function waitTillLoaded(): void;

    public function isLoggedIn(): bool;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(DashboardPageInterface::class, 'CoreShop\Behat\Page\Studio\DashboardPageInterface');
