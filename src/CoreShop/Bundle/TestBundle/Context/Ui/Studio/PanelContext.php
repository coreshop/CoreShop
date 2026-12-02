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
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Element\Studio\MainNavigationElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;
use CoreShop\Bundle\TestBundle\Registry\PanelRegistryInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for opening the panels in Pimcore Studio (CoreShop's countries, currencies, ..., and those of
 * every bundle that registers its panels, see {@see PanelRegistryInterface}). What happens inside a
 * list/detail panel is covered by {@see EntityManagerContext}.
 */
final class PanelContext implements Context
{
    use StepArgumentTrait;

    // The panel is captured together with the words around it, see {@see StepArgumentTrait}.
    // The elements take it apart ({@see PanelElementInterface}).

    public function __construct(
        private MainNavigationElementInterface $mainNavigation,
        private PanelElementInterface $panel,
        private ?PanelRegistryInterface $panels = null,
    ) {
    }

    /**
     * Smoke test of every registered panel (or of the panels of one group, see
     * {@see PanelRegistryInterface}): each one is opened through the main navigation and has to load
     * without errors. One failure lists every panel that failed.
     */
    #[Then('/^every registered panel(?: of the group ("[^"]+"))? should open without errors$/')]
    public function everyRegisteredPanelShouldOpenWithoutErrors(?string $group = null): void
    {
        Assert::notNull($this->panels, 'No panel registry is configured.');
        $group = null === $group || '' === $group ? null : $this->unquote($group);
        $names = $this->panels->getNames($group);
        Assert::notEmpty($names, sprintf('No panel is registered%s.', null === $group ? '' : sprintf(' in the group "%s"', $group)));

        $problems = [];

        foreach ($names as $name) {
            $panel = sprintf('CoreShop %s panel', $name);

            try {
                $this->iOpenThePanel($panel);
                $this->panel->waitTillLoaded($panel);
                $errors = $this->panel->getErrors();

                if ([] !== $errors) {
                    $problems[] = sprintf('- %s shows errors: "%s"', $name, implode('", "', $errors));
                }
            } catch (\Throwable $exception) {
                $problems[] = sprintf('- %s: %s', $name, $exception->getMessage());
            }
        }

        Assert::isEmpty($problems, sprintf("These panels did not open without errors:\n%s", implode("\n", $problems)));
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

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(PanelContext::class, 'CoreShop\Behat\Context\Ui\Studio\CoreShopPanelContext');
