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
 * The CoreShop settings panel (widget `coreshop-settings-widget`): one tab per store with the
 * schema form of the store settings (`coreshop_store_settings`, fields such as `guest_checkout`,
 * `order_prefix`, in collapsible sections) and one "Save" button for all stores. Stores are
 * addressed by their name; the fields with {@see FormElementInterface}, scoped to
 * {@see getStoreForm()}.
 */
interface SettingsElementInterface
{
    /**
     * Waits until the panel has loaded the stores and their settings.
     */
    public function waitTillLoaded(): void;

    /**
     * @return list<string> the names of the stores, in the order of the tabs
     */
    public function getStores(): array;

    public function openStore(string $store): void;

    public function getOpenStore(): string;

    /**
     * The form of the store whose tab is open.
     */
    public function getStoreForm(): NodeElement;

    /**
     * Clicks "Save" and waits until Studio has confirmed or refused it.
     *
     * @return bool whether Studio confirmed it
     */
    public function save(): bool;

    /**
     * Loads Studio again and opens the panel: what it shows then comes from the server.
     */
    public function reload(): void;

    public function hasNoStoresHint(): bool;

    /**
     * @return list<string>
     */
    public function getErrors(): array;
}
