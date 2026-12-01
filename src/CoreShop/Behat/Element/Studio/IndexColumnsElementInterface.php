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

namespace CoreShop\Behat\Element\Studio;

use Behat\Mink\Element\NodeElement;

/**
 * The "Fields" tab of an opened index: the fields of the class of the index (left) and the
 * columns of the index (right), and the dialog that configures one column.
 *
 * A field of the class is addressed by its section and its name, `fields > sku`: the section is
 * the key of the top level node the field is listed in (`fields`, `systemfields`,
 * `localizedfields`, the key of an object brick or a field collection, `{id}{name}` of a
 * classification store group). Columns are addressed by their name.
 *
 * The dialog is a form like any other, its fields (`name`, `columnType`, `getter`,
 * `getterConfig.…`, `interpreter`, `interpreterConfig.…`) are driven with
 * {@see FormElementInterface} in the scope {@see getColumnDialog()}.
 */
interface IndexColumnsElementInterface
{
    /**
     * Opens the "Fields" tab and waits until the fields of the class have been loaded.
     */
    public function open(): void;

    /**
     * The fields the class tree offers, by section, in the order of the tree.
     *
     * @return array<string, list<string>>
     */
    public function getClassFields(): array;

    /**
     * Opens the column dialog for a field of the class (the "add" action of the tree).
     */
    public function addClassField(string $field): void;

    /**
     * Opens the column dialog of a column (the "edit" action of the column list).
     */
    public function openColumn(string $name): void;

    public function removeColumn(string $name): void;

    /**
     * Names of the columns, in the order of the list.
     *
     * @return list<string>
     */
    public function getColumns(): array;

    /**
     * The column type each column shows in the list, by column name.
     *
     * @return array<string, string>
     */
    public function getColumnTypes(): array;

    public function isColumnDialogOpen(): bool;

    public function getColumnDialog(): NodeElement;

    /**
     * Clicks "Apply". Returns whether the dialog took the column (it closed); otherwise
     * {@see getColumnDialogErrors()} tells why.
     */
    public function applyColumnDialog(): bool;

    /**
     * @return list<string>
     */
    public function getColumnDialogErrors(): array;

    public function closeColumnDialog(): void;

    /**
     * What the tab shows instead of the class tree when the index has no class.
     */
    public function getHint(): ?string;
}
