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

namespace CoreShop\Behat\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\AboutDialogElementInterface;
use CoreShop\Bundle\CoreBundle\Application\Version;
use Webmozart\Assert\Assert;

/**
 * Steps for the "About CoreShop" dialog, opened with
 * `When I open "CoreShop > About CoreShop" in the main navigation`.
 */
final class AboutContext implements Context
{
    public function __construct(
        private AboutDialogElementInterface $aboutDialog,
    ) {
    }

    #[Then('the about dialog should show the version of CoreShop')]
    public function theAboutDialogShouldShowTheVersion(): void
    {
        // The label is styled in capitals.
        Assert::same(
            mb_strtolower($this->aboutDialog->getVersion()),
            mb_strtolower(sprintf('Version %s', Version::getVersion())),
        );
    }

    #[When('I close the about dialog')]
    public function iCloseTheAboutDialog(): void
    {
        $this->aboutDialog->close();
    }

    #[Then('the about dialog should be closed')]
    public function theAboutDialogShouldBeClosed(): void
    {
        Assert::false($this->aboutDialog->isOpen(), 'The about dialog is still open.');
    }
}
