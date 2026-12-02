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
 * The data object editor of Pimcore Studio: the editor of one object with its tabs ("Edit",
 * "Properties", "Versions", ...), the layout of the class on the "Edit" tab and the toolbar.
 *
 * Fields are addressed by their field name in the class definition (`sku`, `storeValues`).
 * Localized fields are addressed by their plain name (`name`) and show the language of the
 * toolbar. Fields inside a container are addressed with the names Studio nests them with,
 * joined by a dot.
 *
 * The element returned for a field is its form item (label and widget). Use it as the scope of
 * {@see FormElementInterface} with the path {@see FormElementInterface::SELF} to work with the
 * widget itself, or with the path of a field inside it for the CoreShop field types that render
 * a form of their own (`additionalUnits[1].conversionRate` inside `unitDefinitions`).
 *
 * A field on a layout tab that is not open is still found: {@see getField()} opens the tabs
 * around it first.
 */
interface ObjectEditorElementInterface
{
    /**
     * Opens the editor of an object through the deep link of Studio
     * (`/pimcore-studio/data-object/{id}`) and waits until it has been loaded.
     */
    public function open(int $id): void;

    /**
     * Opens the editor of an object from the data object tree, expanding the folders on the
     * way. $path is the full path of the object (`/products/shoe`).
     */
    public function openThroughTree(string $path, int $id): void;

    /**
     * Whether the editor of the object is the one that is shown. Without an id: the object
     * that has been opened last.
     */
    public function isOpen(?int $id = null): bool;

    /**
     * Waits until the editor shows the form of the object (no skeletons or spinners any more).
     */
    public function waitTillLoaded(): void;

    /**
     * The id of the object that has been opened last.
     */
    public function getObjectId(): int;

    /**
     * The editor of the object that has been opened last (tabs, content and toolbar).
     */
    public function getEditor(): NodeElement;

    /**
     * The toolbar below the editor (reload, language, the buttons bundles add, save).
     */
    public function getToolbar(): NodeElement;

    /**
     * Opens a tab of the editor by its key: `edit`, `preview`, `properties`, `versions`,
     * `schedule`, `dependencies`, `notes-events`, `tags`, `variants`. Returns its content.
     */
    public function openTab(string $key): NodeElement;

    /**
     * Keys of the tabs the editor offers.
     *
     * @return list<string>
     */
    public function getTabs(): array;

    /**
     * Number of rows the grid on a tab of the editor lists (the "variants" tab lists the
     * variants of the object). Opens the tab.
     */
    public function countListedObjects(string $tab): int;

    /**
     * Opens a tab of the layout of the class ("Price & Units") by its title.
     */
    public function openLayoutTab(string $title): void;

    /**
     * Titles of the layout tabs of the "Edit" tab, outermost tab panel first.
     *
     * @return list<string>
     */
    public function getLayoutTabs(): array;

    public function hasField(string $name): bool;

    /**
     * The form item of a field. Opens the layout tabs around the field and waits until the
     * field has finished loading.
     */
    public function getField(string $name): NodeElement;

    /**
     * The text of the label of a field.
     */
    public function getFieldLabel(string $name): string;

    /**
     * Sets a field whatever widget it uses, see {@see FormElementInterface::fill()}.
     */
    public function fill(string $name, string $value): void;

    /**
     * The value of a field as the user sees it, see {@see FormElementInterface::getValue()}.
     */
    public function getValue(string $name): string;

    /**
     * Empties a select with the clear button of the select.
     */
    public function clearSelection(string $name): void;

    public function isReadOnly(string $name): bool;

    /**
     * What Studio shows instead of a field it cannot render ("Unknown data type", an error
     * boundary). Empty when all fields of the layout have been rendered.
     *
     * @return list<string>
     */
    public function getRenderingProblems(): array;

    /**
     * Clicks "Save & Publish" and waits for the outcome. Returns whether the object has been
     * saved; the messages of a failed save are available through {@see getErrors()}. A failed
     * automatic save of a draft ({@see waitForAutoSave()}) is not a failed save.
     */
    public function saveAndPublish(): bool;

    /**
     * Reloads the object with the reload button of the toolbar (discarding unsaved changes) and
     * waits until the editor shows the object again.
     */
    public function reload(): void;

    /**
     * Studio saves a draft of the object automatically a moment after it has been changed.
     * Waits for that and returns whether it worked: false when Studio reports that the
     * automatic save failed.
     */
    public function waitForAutoSave(): bool;

    /**
     * Clicks a button of the toolbar by its test id (the buttons CoreShop adds carry one).
     */
    public function clickToolbarButton(string $testId): void;

    public function hasToolbarButton(string $testId): bool;

    /**
     * Error dialogs, messages and notifications Studio shows; after {@see saveAndPublish()}
     * the ones of the save.
     *
     * @return list<string>
     */
    public function getErrors(): array;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ObjectEditorElementInterface::class, 'CoreShop\Behat\Element\Studio\ObjectEditorElementInterface');
