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

namespace CoreShop\Behat\Page\Studio;

class DashboardPage extends AbstractStudioPage implements DashboardPageInterface
{
    protected function getPath(): string
    {
        return '/';
    }

    public function waitTillLoaded(): void
    {
        $this->waitForVisible('css', $this->testId('main-nav-trigger'));
        $this->waitForVisible('css', $this->testId('user-menu-avatar'));
    }

    public function isLoggedIn(): bool
    {
        return $this->hasVisible('css', $this->testId('user-menu-avatar'));
    }
}
