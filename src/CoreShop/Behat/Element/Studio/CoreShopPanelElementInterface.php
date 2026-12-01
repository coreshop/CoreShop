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
 * A CoreShop resource panel (Studio widget) such as countries or currencies, addressed by its
 * name in the features, e.g. "countries" or "tax rule groups". The name may be wrapped the way
 * steps capture it: "CoreShop countries panel".
 */
interface CoreShopPanelElementInterface
{
    /**
     * Labels of the main navigation entries that open the panel.
     *
     * @return list<string>
     */
    public function getNavigationPath(string $panel): array;

    public function waitTillOpen(string $panel): void;

    /**
     * The content of the panel's widget, waits until it is visible. Use it as the scope for
     * everything that happens inside one panel.
     */
    public function getWidget(string $panel): NodeElement;

    public function isOpen(string $panel): bool;

    /**
     * Waits until the panel shows neither skeletons nor spinners and every request of the page has
     * been answered, for a moment in a row.
     */
    public function waitTillLoaded(string $panel): void;

    /**
     * Panels that list Pimcore objects (customers, customer groups) show a hint instead of the
     * listing when the folder they list does not exist. Waits until the panel has decided.
     */
    public function hasMissingFolderHint(string $panel): bool;

    /**
     * Whether the object listing of such a panel shows a row for the object with the given key.
     * With $expected it waits for the listing to catch up with that expectation.
     */
    public function hasListedObject(string $panel, string $key, ?bool $expected = null): bool;

    /**
     * Texts of the errors Studio currently shows (error dialogs, messages, notifications).
     *
     * @return list<string>
     */
    public function getErrors(): array;

    /**
     * The id (and component) of the widget of the panel, e.g. `coreshop-address-countries`.
     */
    public function getWidgetId(string $panel): string;
}
