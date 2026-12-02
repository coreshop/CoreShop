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

namespace CoreShop\Behat\Element\Frontend;

/**
 * The product filter of a category page (`Category/index`, block `left`, one template per
 * condition type in `Category/filter/`). A condition is addressed by its field name (the name of
 * its inputs: `sku`, `categoryIds`, the `name` of a search condition), or by its label when it
 * has no field (`nested`). Options are addressed by their label or their value.
 *
 * - radios/checkboxes (select, multiselect, boolean, category and relational types): the labels
 *   of the options, several comma separated;
 * - a range: `"15 - 35"` (the two inputs `<field>-min`, `<field>-max`);
 * - a search: the text.
 */
interface FilterElementInterface
{
    public function isShown(): bool;

    /**
     * @return list<array{condition: string, type: string}> every condition (also the inner ones of
     *                                                      nested conditions) in the order shown
     */
    public function getConditions(): array;

    /**
     * @return list<string> labels of the options; for a range `"<min> - <max>"`, for a search nothing
     */
    public function getOffered(string $condition): array;

    /**
     * @return list<string> labels of the chosen options; for a range `"<from> - <to>"`, for a search its text
     */
    public function getChosen(string $condition): array;

    public function choose(string $condition, string $value): void;

    /**
     * Unchecks options (checkboxes) or empties a search.
     */
    public function clear(string $condition, string $value): void;

    /**
     * Submits the filter form.
     */
    public function apply(): void;
}
