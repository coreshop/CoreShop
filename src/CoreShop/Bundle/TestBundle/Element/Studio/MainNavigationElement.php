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
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class MainNavigationElement extends Element implements MainNavigationElementInterface
{
    use StudioInteractionTrait;

    public function open(): void
    {
        if ($this->isOpen()) {
            return;
        }

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('main-nav-trigger')));
        $this->waitForVisible('css', $this->testId('main-nav-menu'));
    }

    public function isOpen(): bool
    {
        return $this->hasVisible('css', $this->testId('main-nav-menu'));
    }

    public function openEntry(array $path): void
    {
        $this->clickWhenReady($this->expandPath($path));
    }

    public function hasEntry(array $path): bool
    {
        $label = array_pop($path);

        if (null === $label) {
            return false;
        }

        $scope = $this->expandParents($path);

        try {
            $this->waitForVisible('xpath', $this->entryButtonXpath($label), $scope, 10);
        } catch (\RuntimeException) {
            return false;
        }

        return true;
    }

    public function getChildLabels(array $path): array
    {
        $item = $this->expandParents($path);

        // The first nested list holds the direct children, deeper lists belong to them.
        $this->waitForVisible('xpath', '(./div//ul)[1]/li/button', $item);

        return array_values(array_map(
            static fn (NodeElement $button): string => trim($button->getText()),
            $item->findAll('xpath', '(./div//ul)[1]/li/button'),
        ));
    }

    public function getLeafPaths(array $path): array
    {
        $item = $this->expandParents($path);
        $this->waitForVisible('xpath', '(./div//ul)[1]/li/button', $item);

        // Read the whole level first: expanding an entry below re-renders the list.
        $children = [];

        foreach ($item->findAll('xpath', '(./div//ul)[1]/li[button]') as $child) {
            $children[] = [
                trim($child->find('xpath', './button')?->getText() ?? ''),
                null !== $child->find('xpath', './div[starts-with(@data-testid, "nav-submenu-")]'),
            ];
        }

        $paths = [];

        foreach ($children as [$label, $hasChildren]) {
            if (!$hasChildren) {
                $paths[] = $label;

                continue;
            }

            foreach ($this->getLeafPaths([...$path, $label]) as $below) {
                $paths[] = $label . ' > ' . $below;
            }
        }

        return $paths;
    }

    /**
     * Expands all entries but the last one and returns the button of the last one.
     *
     * @param list<string> $path
     */
    private function expandPath(array $path): NodeElement
    {
        $label = array_pop($path);

        if (null === $label) {
            throw new \InvalidArgumentException('The navigation path must not be empty.');
        }

        $button = null;

        $this->waitUntil(
            function () use ($path, $label, &$button): bool {
                $scope = $this->tryToExpand($path);
                $button = null === $scope ? null : $this->findVisible('xpath', $this->entryButtonXpath($label), $scope);

                return null !== $button;
            },
            sprintf('The main navigation has no entry "%s"', implode(' > ', [...$path, $label])),
        );

        /** @var NodeElement $button */
        return $button;
    }

    /**
     * Expands the given entries and returns the list item of the last one, which holds its
     * children. Without entries, the navigation itself is returned.
     *
     * @param list<string> $path
     */
    private function expandParents(array $path): NodeElement
    {
        $item = null;

        $this->waitUntil(
            function () use ($path, &$item): bool {
                $item = $this->tryToExpand($path);

                return null !== $item;
            },
            sprintf('The main navigation entry "%s" did not expand', implode(' > ', $path)),
        );

        /** @var NodeElement $item */
        return $item;
    }

    /**
     * One pass over the path that never waits: returns null when an entry is not there (yet)
     * or had to be expanded first. An entry that has just been expanded can collapse again
     * while Studio is still settling after login, so callers repeat the whole pass until every
     * entry of the path is open at the same time.
     *
     * @param list<string> $path
     */
    private function tryToExpand(array $path): ?NodeElement
    {
        $this->open();

        $scope = $this->findVisible('css', $this->testId('main-nav-menu'));

        foreach ($path as $label) {
            $button = null === $scope ? null : $this->findVisible('xpath', $this->entryButtonXpath($label), $scope);

            if (null === $button) {
                return null;
            }

            $scope = $button->getParent();

            // Clicking an open entry would collapse it again.
            if (!$this->isActive($scope)) {
                $button->click();

                if (!$this->isActive($scope)) {
                    return null;
                }
            }
        }

        return $scope;
    }

    /**
     * Reads the state from the browser, it changes with every click.
     *
     * @phpstan-impure
     */
    private function isActive(NodeElement $item): bool
    {
        return str_contains((string) $item->getAttribute('class'), 'is-active');
    }

    /**
     * Matches the button by its label only. The string value of the whole button is no use: an
     * entry's icon may be inline SVG markup with a `<style>` element (the CoreShop logo is),
     * and its CSS would be part of the text.
     */
    private function entryButtonXpath(string $label): string
    {
        $hasLabel = sprintf('text()[normalize-space(.) = %s]', $this->xpathLiteral($label));

        return sprintf(
            './/li[contains(concat(" ", normalize-space(@class), " "), " main-nav__list-item ")]'
            . '/button[%1$s or .//*[not(self::style) and not(ancestor-or-self::*[local-name() = "svg"])][%1$s]]',
            $hasLabel,
        );
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(MainNavigationElement::class, 'CoreShop\Behat\Element\Studio\MainNavigationElement');
