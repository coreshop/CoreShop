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
 * The class definition editor of Pimcore Studio ("Data Management > Data Model Definitions >
 * Classes"): the list of classes, and for the class that has been opened its layout tree and
 * the settings form of the selected field.
 *
 * Field types are addressed by their id (`coreShopCountry`), the id the PHP CoreExtension and
 * the `DynamicTypeFieldDefinition*` of Studio share. Settings of a field are addressed by the
 * name of the PHP property they are stored in (`name`, `title`, `minValue`, `stack`): the
 * settings form names its fields after them.
 *
 * Studio has no test ids in the class editor; the elements are found by the menu keys of the
 * "add field" menu (`add-coreShopCountry`) and the ids of the form fields.
 */
interface ClassEditorElementInterface
{
    /**
     * Opens the class editor through the main navigation and the class by its name, and waits
     * until its layout tree is shown.
     */
    public function open(string $className): void;

    /**
     * Ids of the field types the "Add Data Component > CoreShop" menu of a layout element (by
     * its name, `Layout`) offers.
     *
     * @return list<string>
     */
    public function getOfferedCoreShopFieldTypes(string $parent): array;

    /**
     * Adds a field of a CoreShop field type to a layout element through its "Add Data Component >
     * CoreShop" menu. The new field is selected afterwards, its settings are shown.
     */
    public function addCoreShopField(string $parent, string $type): void;

    /**
     * Selects a field (or layout element) in the layout tree by its name and shows its settings.
     */
    public function selectField(string $name): void;

    /**
     * The type the settings form shows the settings of, as Studio names it (`CoreShop Country`).
     * Null when the settings form is not shown.
     */
    public function getSettingsType(): ?string;

    /**
     * What Studio shows instead of the settings of a field it cannot handle ("Type not
     * supported", an error boundary). Empty when the settings form has been rendered.
     *
     * @return list<string>
     */
    public function getSettingsProblems(): array;

    /**
     * Names of the settings the settings form of the selected field has.
     *
     * @return list<string>
     */
    public function getSettingNames(): array;

    /**
     * Changes a setting of the selected field: text and number fields get the value typed in,
     * switches are switched on with `true` and off with `false`, selects get the option with the
     * value as label.
     *
     * The editor takes changed settings over 300 ms after the last change, there is nothing to
     * see when it has. Changing `name` waits until the layout tree shows the new name, which
     * means every setting changed before has been taken over as well: change the name last.
     */
    public function setSetting(string $setting, string $value): void;

    /**
     * A setting of the selected field as the user sees it: the text of an input, `true`/`false`
     * for a switch, the label of the selected option of a select.
     */
    public function getSetting(string $setting): string;

    /**
     * Clicks "Save" and waits for the outcome. Returns whether the class has been saved; the
     * messages of a failed save are available through {@see getErrors()}.
     */
    public function save(): bool;

    /**
     * Loads the class again from the server with the reload button of the editor (unsaved
     * changes are lost) and waits until the layout tree is shown again.
     */
    public function reload(): void;

    /**
     * @return list<string>
     */
    public function getErrors(): array;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ClassEditorElementInterface::class, 'CoreShop\Behat\Element\Studio\ClassEditorElementInterface');
