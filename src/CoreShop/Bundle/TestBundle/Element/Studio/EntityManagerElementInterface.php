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

use Behat\Mink\Element\NodeElement;

/**
 * The list/detail UI most CoreShop resource panels share (EntityList + EntityTabbedLayout of
 * the ResourceBundle): a tree of entries on the left, one tab per opened entry on the right
 * and a toolbar to reload and save the active one.
 *
 * Methods that work on the list or the tabs take the panel name (see
 * {@see PanelElementInterface}), methods that work on "the opened entry" act on the
 * entry whose detail view is currently visible.
 */
interface EntityManagerElementInterface
{
    /**
     * Creates an entry through the panel's "New" action, which asks for its name, and waits
     * until the dialog has closed.
     */
    public function createEntry(string $panel, string $name): void;

    /**
     * Fills in and confirms the "New" dialog without expecting it to succeed. An empty name
     * leaves the field untouched.
     */
    public function submitCreateDialog(string $panel, string $name): void;

    public function isCreateDialogOpen(): bool;

    /**
     * Validation messages the "New" dialog shows below its field.
     *
     * @return list<string>
     */
    public function getCreateDialogErrors(): array;

    public function cancelCreateDialog(): void;

    /**
     * Whether the list of the panel contains the entry. Waits until the list has loaded; with
     * $expected it also waits for the list to catch up with that expectation.
     */
    public function hasEntry(string $panel, string $name, ?bool $expected = null): bool;

    /**
     * Name of the list group the entry is shown in (e.g. the zone of a country), null when the
     * list is not grouped.
     */
    public function getGroupOfEntry(string $panel, string $name): ?string;

    /**
     * Reloads the list through its toolbar.
     */
    public function reloadList(string $panel): void;

    /**
     * Opens an entry from the list and waits until its detail view has loaded.
     */
    public function openEntry(string $panel, string $name): void;

    /**
     * Whether a tab for the entry is open. With $expected it waits for that state.
     */
    public function hasOpenTab(string $panel, string $title, ?bool $expected = null): bool;

    /**
     * Closes the tab of an entry; unsaved changes are discarded.
     */
    public function closeTab(string $panel, string $title): void;

    /**
     * Deletes an entry through the context menu of the list and waits until it is gone.
     */
    public function deleteEntry(string $panel, string $name): void;

    /**
     * The detail view of the opened entry, once it has finished loading. The scope for its
     * form fields.
     */
    public function getDetail(): NodeElement;

    public function hasUnsavedChanges(): bool;

    /**
     * Clicks "Save & Publish" and waits until the request has finished.
     *
     * @return bool whether the entry has been saved
     */
    public function save(): bool;

    /**
     * Reloads the opened entry from the server and waits until its detail view is back.
     */
    public function reload(): void;

    /**
     * Switches the language localized fields are edited in (toolbar of localizable panels).
     */
    public function switchLocale(string $locale): void;

    public function getLocale(): string;

    /**
     * Texts of the errors Studio currently shows (error dialogs, messages, notifications).
     *
     * @return list<string>
     */
    public function getErrors(): array;

    /**
     * Clicks the close button of the tab of an opened entry and leaves any question open.
     */
    public function clickCloseOfTab(string $panel, string $title): void;

    public function activateTab(string $panel, string $title): void;

    /**
     * Clicks "Reload" of the opened entry and leaves any question open.
     */
    public function clickReload(): void;

    /**
     * Whether Studio asks to discard unsaved changes (before closing a tab or reloading).
     */
    public function isDiscardQuestionShown(): bool;

    /**
     * Answers the question to discard unsaved changes.
     */
    public function answerDiscardQuestion(bool $discard): void;

    /**
     * Drags an entry onto a group of the list with real pointer actions (press, move, release).
     */
    public function dragEntryOntoGroup(string $panel, string $name, string $group): void;

    /**
     * Drags an entry of one panel onto a form field shown in another panel (both side by side),
     * with real pointer input ({@see \CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait::dragAndDrop()}).
     */
    public function dragEntryOntoField(string $panel, string $name, string $targetPanel, string $field): void;

    /**
     * Saves the opened entry of the given panel, for pages that show several panels side by side
     * ({@see save()} uses the first one on the page). Returns whether it has been saved.
     */
    public function saveInPanel(string $panel): bool;

    public function hasUnsavedChangesInPanel(string $panel): bool;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(EntityManagerElementInterface::class, 'CoreShop\Behat\Element\Studio\EntityManagerElementInterface');
