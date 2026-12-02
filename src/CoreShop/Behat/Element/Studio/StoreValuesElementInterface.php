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
 * A store values field (`coreShopStoreValues`, "storeValues" of a product) in the data object
 * editor: one tab per store with the price of the store and, for products with additional
 * units, a price per unit.
 *
 * $field is the name of the object field, see {@see ObjectEditorElementInterface}. Stores and
 * units are addressed by their name.
 */
interface StoreValuesElementInterface
{
    /**
     * Names of the stores the field has a tab for, in the order of the tabs.
     *
     * @return list<string>
     */
    public function getStores(string $field): array;

    /**
     * Opens the tab of a store and returns its content: the scope for
     * {@see FormElementInterface}, whose field `price` is the price of the store.
     */
    public function openStore(string $field, string $store): NodeElement;

    public function setPrice(string $field, string $store, string $price): void;

    public function getPrice(string $field, string $store): string;

    /**
     * The currency symbol shown next to the price of a store.
     */
    public function getCurrency(string $field, string $store): string;

    /**
     * Whether the values of the store are inherited from the parent object.
     */
    public function isInherited(string $field, string $store): bool;

    /**
     * Names of the units a store lists a price for, in the order of the list.
     *
     * @return list<string>
     */
    public function getUnits(string $field, string $store): array;

    public function setUnitPrice(string $field, string $store, string $unit, string $price): void;

    public function getUnitPrice(string $field, string $store, string $unit): string;

    /**
     * The conversion rate the unit prices list shows for a unit.
     */
    public function getUnitConversionRate(string $field, string $store, string $unit): string;
}
