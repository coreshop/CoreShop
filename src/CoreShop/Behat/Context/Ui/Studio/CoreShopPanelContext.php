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
use CoreShop\Behat\Element\Studio\CoreShopPanelElementInterface;
use CoreShop\Behat\Element\Studio\MainNavigationElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for opening the CoreShop panels in Pimcore Studio (countries, currencies, ...). What
 * happens inside a list/detail panel is covered by {@see EntityManagerContext}.
 */
final class CoreShopPanelContext implements Context
{
    // The panel is captured together with the words around it, see {@see StepArgumentTrait}.
    // The elements take it apart ({@see CoreShopPanelElementInterface}).

    public function __construct(
        private MainNavigationElementInterface $mainNavigation,
        private CoreShopPanelElementInterface $panel,
    ) {
    }

    #[When('/^I open the (CoreShop [a-z ]+ panel)$/')]
    public function iOpenThePanel(string $panel): void
    {
        $this->mainNavigation->openEntry($this->panel->getNavigationPath($panel));
        $this->panel->waitTillOpen($panel);
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should be open$/')]
    public function thePanelShouldBeOpen(string $panel): void
    {
        Assert::true($this->panel->isOpen($panel), sprintf('The %s is not open.', $panel));
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should load without errors$/')]
    public function thePanelShouldLoadWithoutErrors(string $panel): void
    {
        $this->panel->waitTillLoaded($panel);

        $errors = $this->panel->getErrors();

        Assert::isEmpty(
            $errors,
            sprintf('The %s shows errors: "%s".', $panel, implode('", "', $errors)),
        );
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should say that its folder is missing$/')]
    public function thePanelShouldSayThatItsFolderIsMissing(string $panel): void
    {
        Assert::true($this->panel->hasMissingFolderHint($panel), sprintf('The %s does not say that its folder is missing.', $panel));
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should list the object ("[^"]+")$/')]
    public function thePanelShouldListTheObject(string $panel, string $key): void
    {
        $key = trim($key, '"');

        Assert::false($this->panel->hasMissingFolderHint($panel), sprintf('The %s says that its folder is missing.', $panel));
        Assert::true($this->panel->hasListedObject($panel, $key, true), sprintf('The %s does not list the object "%s".', $panel, $key));
    }
}
