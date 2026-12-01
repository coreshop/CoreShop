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

/**
 * The variant generator: a button in the toolbar of the data object editor of a product and the
 * dialog it opens, which lists the attribute groups of the product with their attributes and
 * creates a variant for every combination of the chosen attributes.
 *
 * Groups and attributes are addressed by their name (the key of their object).
 */
interface VariantGeneratorElementInterface
{
    /**
     * Whether the toolbar of the object that is open offers the generator.
     */
    public function isOffered(): bool;

    /**
     * Opens the dialog and waits until the attributes have been loaded.
     */
    public function open(): void;

    public function isOpen(): bool;

    /**
     * Names of the attribute groups the dialog lists.
     *
     * @return list<string>
     */
    public function getGroups(): array;

    /**
     * Names of the attributes the dialog lists, of all groups in the order of the list.
     *
     * @return list<string>
     */
    public function getAttributes(): array;

    /**
     * Ticks an attribute.
     */
    public function choose(string $attribute): void;

    /**
     * Whether the dialog says that every group needs an attribute.
     */
    public function asksForEveryGroup(): bool;

    /**
     * Whether the dialog says that the product has no attribute groups.
     */
    public function saysThereAreNoAttributes(): bool;

    public function canGenerate(): bool;

    /**
     * Confirms the dialog and waits until it has been closed.
     */
    public function generate(): void;

    public function close(): void;
}
