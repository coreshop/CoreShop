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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Element\Studio\MainNavigationElementInterface;
use Webmozart\Assert\Assert;

/**
 * Navigation paths are written as labels separated by ">", e.g. "CoreShop > Localization".
 */
final class NavigationContext implements Context
{
    public function __construct(
        private MainNavigationElementInterface $mainNavigation,
    ) {
    }

    #[When('I open the main navigation')]
    public function iOpenTheMainNavigation(): void
    {
        $this->mainNavigation->open();
    }

    #[Then('the main navigation should be open')]
    public function theMainNavigationShouldBeOpen(): void
    {
        Assert::true($this->mainNavigation->isOpen());
    }

    #[When('/^I open "([^"]+)" in the main navigation$/')]
    public function iOpenAnEntry(string $path): void
    {
        $this->mainNavigation->openEntry($this->parsePath($path));
    }

    #[Then('/^the main navigation should have an entry "([^"]+)"$/')]
    public function theMainNavigationShouldHaveAnEntry(string $path): void
    {
        Assert::true(
            $this->mainNavigation->hasEntry($this->parsePath($path)),
            sprintf('The main navigation has no entry "%s".', $path),
        );
    }

    #[Then('/^the "([^"]+)" navigation entry should contain:$/')]
    public function theEntryShouldContain(string $path, TableNode $table): void
    {
        $labels = $this->mainNavigation->getChildLabels($this->parsePath($path));

        foreach ($table->getColumn(0) as $expected) {
            Assert::inArray(
                $expected,
                $labels,
                sprintf('"%s" has no entry "%%s", it has: %s.', $path, implode(', ', $labels)),
            );
        }
    }

    /**
     * Fails for an entry that is missing and for one the table does not list, in the order of the
     * navigation: a new entry fails the scenario until it is added (and covered).
     */
    #[Then('/^the "([^"]+)" navigation entry should contain exactly:$/')]
    public function theEntryShouldContainExactly(string $path, TableNode $table): void
    {
        $labels = $this->mainNavigation->getChildLabels($this->parsePath($path));

        Assert::same($labels, $table->getColumn(0), sprintf('"%s" has the entries: %s.', $path, implode(', ', $labels)));
    }

    /**
     * Every entry below the given one that opens something, as its path below it, separated by
     * ", " (in the order of the navigation): `"Localization > Countries, About CoreShop"`. Fails
     * for an entry the user should not see as well as for a missing one.
     */
    #[Then('/^the ("[^"]+") navigation entry should lead to exactly ("[^"]*")$/')]
    public function theEntryShouldLeadToExactly(string $path, string $expected): void
    {
        $path = trim($path, '"');
        $expected = array_values(array_filter(array_map('trim', explode(',', trim($expected, '"'))), static fn (string $entry): bool => '' !== $entry));
        $paths = $this->mainNavigation->getLeafPaths($this->parsePath($path));

        Assert::same($paths, $expected, sprintf('"%s" leads to: %s.', $path, implode(', ', $paths)));
    }

    /**
     * @return list<string>
     */
    private function parsePath(string $path): array
    {
        return array_values(array_filter(array_map('trim', explode('>', $path)), static fn (string $label): bool => '' !== $label));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(NavigationContext::class, 'CoreShop\Behat\Context\Ui\Studio\NavigationContext');
