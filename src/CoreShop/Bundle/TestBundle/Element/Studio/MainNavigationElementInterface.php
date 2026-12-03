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
 * The main navigation of Pimcore Studio. Entries are addressed by their (translated) labels,
 * from the top level down, e.g. `['CoreShop', 'Localization', 'Countries']`.
 */
interface MainNavigationElementInterface
{
    public function open(): void;

    public function isOpen(): bool;

    /**
     * Opens every entry along the path and clicks the last one.
     *
     * @param list<string> $path
     */
    public function openEntry(array $path): void;

    /**
     * @param list<string> $path
     */
    public function hasEntry(array $path): bool;

    /**
     * Labels of the entries directly below the given one.
     *
     * @param list<string> $path
     *
     * @return list<string>
     */
    public function getChildLabels(array $path): array;

    /**
     * Every entry below the given one that opens something (a widget, a dialog), as its path
     * below the given entry, in the order of the navigation: `['Localization > Countries',
     * 'About CoreShop']`. Entries with children are expanded, they do not count themselves.
     *
     * @param list<string> $path
     *
     * @return list<string>
     */
    public function getLeafPaths(array $path): array;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(MainNavigationElementInterface::class, 'CoreShop\Behat\Element\Studio\MainNavigationElementInterface');
