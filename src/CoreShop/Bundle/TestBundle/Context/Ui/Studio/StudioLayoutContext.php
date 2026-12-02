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
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\StudioLayoutElementInterface;
use Pimcore\Model\DataObject;
use Webmozart\Assert\Assert;

/**
 * The tabs of Studio's main area, widgets opened without the navigation (the way a restored
 * layout or a link opens them), and the layout Studio restores after the page has been loaded
 * again. Tabs are addressed by their title.
 *
 * CoreShop's subclass (`coreshop.behat.context.ui_studio.studio_layout`) adds steps for its sales; use
 * either this context or a subclass in a suite.
 */
class StudioLayoutContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    public function __construct(
        protected StudioLayoutElementInterface $layout,
        protected PanelElementInterface $panel,
    ) {
    }

    /**
     * Opens the widget of a panel through Studio's widget manager, without asking the navigation
     * (which offers only what the user may see).
     */
    #[When('/^I open the (CoreShop [a-z ]+ panel) without the navigation$/')]
    public function iOpenThePanelWithoutTheNavigation(string $panel): void
    {
        $path = $this->panel->getNavigationPath($panel);
        $widget = $this->panel->getWidgetId($panel);

        $this->layout->openWidget($widget, (string) end($path));
    }

    /**
     * Drags the tab of the panel to the right edge of the main area: it gets a tab set of its own,
     * next to the other tabs.
     */
    #[When('/^I move the (CoreShop [a-z ]+ panel) to the right$/')]
    public function iMoveThePanelToTheRight(string $panel): void
    {
        $path = $this->panel->getNavigationPath($panel);

        $this->layout->moveTabToTheRight((string) end($path));
    }

    #[When('I reload Pimcore Studio')]
    public function iReloadStudio(): void
    {
        $this->layout->reload();
    }

    /**
     * A full page load of the deep link of a data object (by its full path): Studio boots with
     * the object and restores the stored layout around it.
     */
    #[When('/^I reload Pimcore Studio with the deep link of the object ("[^"]+")$/')]
    public function iReloadStudioWithTheDeepLinkOfTheObject(string $path): void
    {
        $object = DataObject::getByPath($this->unquote($path));

        Assert::notNull($object, sprintf('There is no object %s.', $path));

        $this->layout->reloadAt(sprintf('/pimcore-studio/data-object/%d', (int) $object->getId()));
    }

    #[When('/^I switch to the tab ("[^"]+")$/')]
    public function iSwitchToTheTab(string $title): void
    {
        $this->layout->activateTab($this->unquote($title));
    }

    #[When('/^I try to close the tab ("[^"]+")$/')]
    public function iTryToCloseTheTab(string $title): void
    {
        $this->layout->clickCloseOfTab($this->unquote($title));
    }

    #[When('I confirm closing the tab')]
    public function iConfirmClosingTheTab(): void
    {
        $this->layout->confirmClose();
    }

    #[When('I cancel closing the tab')]
    public function iCancelClosingTheTab(): void
    {
        $this->layout->cancelClose();
    }

    #[Then('/^Studio should show the tabs ("[^"]*")$/')]
    public function studioShouldShowTheTabs(string $titles): void
    {
        $expected = $this->parseList($titles);
        $tabs = $this->waitFor(fn (): array => $this->layout->getTabs(), static fn (array $tabs): bool => $tabs === $expected);

        Assert::same($tabs, $expected, sprintf('Studio shows the tabs: %s.', implode(', ', $tabs)));
    }

    /**
     * An error dialog, message or notification that contains the text (messages disappear after
     * a few seconds: use it right after the action).
     */
    #[Then('/^Studio should show an error containing ("[^"]+")$/')]
    public function studioShouldShowAnErrorContaining(string $text): void
    {
        $text = $this->unquote($text);
        $errors = $this->waitFor(
            fn (): array => $this->layout->getErrors(),
            static fn (array $errors): bool => [] !== array_filter($errors, static fn (string $error): bool => str_contains($error, $text)),
        );

        Assert::notEmpty(
            array_filter($errors, static fn (string $error): bool => str_contains($error, $text)),
            sprintf('Studio shows no error containing "%s", it shows: "%s".', $text, implode('", "', $errors)),
        );
    }

    #[Then('/^Studio should ask whether to close the tab$/')]
    public function studioShouldAskWhetherToCloseTheTab(): void
    {
        Assert::true(
            $this->waitFor(fn (): bool => $this->layout->isCloseConfirmationShown(), static fn (bool $shown): bool => $shown),
            'Studio does not ask whether to close the tab.',
        );
    }

    /**
     * The tab is closed right away; give a question a moment to show up before saying it did not.
     */
    #[Then('/^Studio should have closed the tab ("[^"]+") without asking$/')]
    public function studioShouldHaveClosedTheTabWithoutAsking(string $title): void
    {
        $title = $this->unquote($title);

        $tabs = $this->waitFor(fn (): array => $this->layout->getTabs(), static fn (array $tabs): bool => !\in_array($title, $tabs, true));

        Assert::false($this->layout->isCloseConfirmationShown(), 'Studio asks whether to close the tab.');
        Assert::notInArray($title, $tabs, sprintf('The tab "%s" is still open.', $title));
    }

    #[Then('/^the tab ("[^"]+") should be marked as modified$/')]
    public function theTabShouldBeMarkedAsModified(string $title): void
    {
        $title = $this->unquote($title);

        Assert::true(
            $this->waitFor(fn (): bool => $this->layout->isTabModified($title), static fn (bool $modified): bool => $modified),
            sprintf('The tab "%s" is not marked as modified.', $title),
        );
    }

    #[Then('/^the tab ("[^"]+") should not be marked as modified$/')]
    public function theTabShouldNotBeMarkedAsModified(string $title): void
    {
        $title = $this->unquote($title);

        Assert::false(
            $this->waitFor(fn (): bool => $this->layout->isTabModified($title), static fn (bool $modified): bool => !$modified),
            sprintf('The tab "%s" is marked as modified.', $title),
        );
    }

    /**
     * @return list<string>
     */
    private function parseList(string $list): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $this->unquote($list))),
            static fn (string $entry): bool => '' !== $entry,
        ));
    }
}
