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

namespace CoreShop\Bundle\TestBundle\Element\Studio;

/**
 * The layout of Pimcore Studio's widget manager: the tabs of the main area (panels, opened data
 * objects), opening a widget without the navigation, and the layout Studio restores after the page
 * has been loaded again. Tabs are addressed by the title they show, without the "*" Studio
 * appends to the title of a modified widget.
 */
interface StudioLayoutElementInterface
{
    /**
     * Opens a widget through Studio's widget manager, the way a navigation entry, a link or a
     * restored layout does (`WidgetManagerActionService::openMainWidget()`), without asking the
     * navigation whether the user may see it.
     *
     * @param array<string, mixed> $config
     */
    public function openWidget(string $component, string $name, array $config = []): void;

    /**
     * Loads the page again once Studio has stored the current layout, and waits for the app.
     */
    public function reload(): void;

    /**
     * Like reload(), but loads the given address of Studio (e.g. the deep link of a data object,
     * `/pimcore-studio/data-object/42`): Studio boots with it and restores the stored layout.
     */
    public function reloadAt(string $path): void;

    /**
     * Titles of the tabs of the main area, in the order of the UI (tab sets from the left).
     *
     * @return list<string>
     */
    public function getTabs(): array;

    /**
     * The components of the tabs Studio has stored for the next page load.
     *
     * @return list<string>
     */
    public function getStoredComponents(): array;

    public function activateTab(string $title): void;

    public function isTabModified(string $title): bool;

    /**
     * Clicks the close button of a tab. A modified widget asks first: the question stays open.
     */
    public function clickCloseOfTab(string $title): void;

    public function isCloseConfirmationShown(): bool;

    public function confirmClose(): void;

    public function cancelClose(): void;

    /**
     * Texts of the error dialogs, messages and notifications Studio shows.
     *
     * @return list<string>
     */
    public function getErrors(): array;

    public function showsTestId(string $testId): bool;

    /**
     * The texts a user reads in the active tab of the main area and in the dialogs, menus and
     * messages that are open: visible text nodes, placeholders and titles, trimmed, each once.
     *
     * @return list<string>
     */
    public function getVisibleTexts(): array;

    /**
     * Drags the tab to the right edge of the main area with the mouse, the way a user puts two
     * widgets side by side: the tab gets a tab set of its own on the right.
     */
    public function moveTabToTheRight(string $title): void;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioLayoutElementInterface::class, 'CoreShop\Behat\Element\Studio\StudioLayoutElementInterface');
