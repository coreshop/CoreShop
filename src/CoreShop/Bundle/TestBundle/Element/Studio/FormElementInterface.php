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
 * Form fields of the CoreShop Studio forms, addressed by their form field name.
 *
 * Every field the schema driven forms render (DynamicForm) is wrapped in an element with the
 * test id `coreshop-field-{name}`; hand-written forms use the same convention. A field is
 * addressed by a path:
 *
 * - `isoCode`: the field "isoCode". Localized fields are addressed by their plain name
 *   (`name`), they show the language chosen in the toolbar.
 * - `taxRules[2].taxRate`: the field "taxRate" in the second row of the collection "taxRules".
 * - `gatewayConfig.factoryName`: the field "factoryName" inside the field "gatewayConfig"
 *   (compound fields and widgets that render a form of their own).
 *
 * - `.` ({@see self::SELF}): $scope itself is the field. For fields that are not wrapped in a
 *   `coreshop-field-` element but located otherwise, e.g. the fields of the data object editor
 *   ({@see ObjectEditorElementInterface}).
 *
 * Fields are looked up among the visible ones of the whole page, or below $scope when given.
 *
 * Forms with tabs (carriers, payment providers, the rule forms) only render the fields of the
 * tab that is open: open the tab of a field first, see {@see openTab()}.
 */
interface FormElementInterface
{
    /**
     * Field path that addresses the scope itself.
     */
    public const SELF = '.';

    public function hasField(string $field, ?NodeElement $scope = null): bool;

    /**
     * Sets a text, textarea or number field by typing into it.
     */
    public function setValue(string $field, string $value, ?NodeElement $scope = null): void;

    /**
     * Types into a text or number field and leaves it, without expecting the field to keep
     * exactly what has been typed: number inputs round to their precision and enforce their
     * limits when they lose the focus. Read the outcome with {@see getValue()}.
     */
    public function type(string $field, string $value, ?NodeElement $scope = null): void;

    /**
     * The value of a field as the user sees it: the content of an input, the labels of the
     * selected options of a select (joined with ", "), "on"/"off" for a switch or checkbox, the
     * full paths of the elements of a relation (joined with ", "), the text of a read-only
     * field.
     */
    public function getValue(string $field, ?NodeElement $scope = null): string;

    /**
     * The label the form shows for a field (without the marker of a required field), empty for a
     * field without a label.
     */
    public function getLabel(string $field, ?NodeElement $scope = null): string;

    /**
     * Waits for the field to show the value, returns false when it does not get there.
     */
    public function waitForValue(string $field, string $expected, ?NodeElement $scope = null): bool;

    public function switchTo(string $field, bool $on, ?NodeElement $scope = null): void;

    /**
     * Picks an option of a select by its label. A multiple select gets the option added.
     */
    public function select(string $field, string $option, ?NodeElement $scope = null): void;

    /**
     * Removes a selected option from a multiple select.
     */
    public function deselect(string $field, string $option, ?NodeElement $scope = null): void;

    /**
     * Labels of the options a select offers.
     *
     * @return list<string>
     */
    public function getOptions(string $field, ?NodeElement $scope = null): array;

    /**
     * Adds a free text entry to a tag field (a select without predefined options).
     */
    public function addTag(string $field, string $tag, ?NodeElement $scope = null): void;

    public function isDisabled(string $field, ?NodeElement $scope = null): bool;

    /**
     * Validation messages shown below the field.
     *
     * @return list<string>
     */
    public function getFieldErrors(string $field, ?NodeElement $scope = null): array;

    /**
     * Adds a row to a collection field (grid or cards).
     */
    public function addRow(string $field, ?NodeElement $scope = null): void;

    /**
     * Removes the row with the given number (starting at 1) from a collection field.
     */
    public function removeRow(string $field, int $row, ?NodeElement $scope = null): void;

    public function countRows(string $field, ?NodeElement $scope = null): int;

    /**
     * Sets a field whatever widget it uses: types into inputs (a date picker takes
     * "2026-12-24 18:00:00"), switches switches and checkboxes ("on"/"off"), picks the option of
     * a select. A multiple select ends up with exactly the options given, separated by ", "
     * ("" selects none), and so does a transfer (two lists of available and selected items).
     *
     * Relations to Pimcore elements (products, categories, customers, documents, ...) are set
     * by the full path of the elements, the way the field shows them ("/shoe" or
     * "/shoe, /hat"); the elements are picked in the element selector of Studio.
     */
    public function fill(string $field, string $value, ?NodeElement $scope = null): void;

    /**
     * Picks elements by their full path in the element selector of Studio that is open (the
     * dialog that lists data objects, opened by a relation field, the "Add Products" button of
     * the order creation, the "Create Order" entry of the main navigation, ...) and applies the
     * selection. A single selection takes one path.
     *
     * @param list<string> $paths
     */
    public function pickElements(array $paths): void;

    /**
     * Opens a tab of a form by its key (`settings`, `rules`, `conditions`, ...) and returns the
     * content of the tab. Tabs carry the test id `coreshop-form-tab-{key}`.
     */
    public function openTab(string $tab, ?NodeElement $scope = null): NodeElement;

    public function hasTab(string $tab, ?NodeElement $scope = null): bool;

    public function isTabOpen(string $tab, ?NodeElement $scope = null): bool;

    /**
     * Whether a tab is greyed out and cannot be opened.
     */
    public function isTabDisabled(string $tab, ?NodeElement $scope = null): bool;

    /**
     * Expands a collapsed section of a form by its key (`category`, `order`, ...) and returns the
     * section. Sections carry the test id `coreshop-form-section-{key}`; the fields of a collapsed
     * section are not rendered until it is opened.
     */
    public function openSection(string $section, ?NodeElement $scope = null): NodeElement;

    public function isSectionOpen(string $section, ?NodeElement $scope = null): bool;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FormElementInterface::class, 'CoreShop\Behat\Element\Studio\FormElementInterface');
