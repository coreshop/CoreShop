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

namespace CoreShop\Bundle\TestBundle\Element\Frontend;

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class PaginationElement extends Element implements PaginationElementInterface
{
    use FrontendInteractionTrait;

    public function isShown(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('pagination'));
    }

    public function getPages(): array
    {
        return array_values(array_map(
            static fn (NodeElement $link): int => (int) $link->getAttribute('data-test-pagination-page'),
            $this->pagination()->findAll('css', $this->testAttribute('pagination-page')),
        ));
    }

    public function getCurrentPage(): ?int
    {
        $current = $this->pagination()->find('css', $this->testAttribute('pagination-current'));

        return null === $current ? null : (int) $current->getAttribute('data-test-pagination-page');
    }

    public function hasPrevious(): bool
    {
        return null !== $this->pagination()->find('css', $this->testAttribute('pagination-previous'));
    }

    public function hasNext(): bool
    {
        return null !== $this->pagination()->find('css', $this->testAttribute('pagination-next'));
    }

    public function goToPage(int $page): void
    {
        $this->clickAndNavigate($this->pageLink($page));
    }

    public function goToPrevious(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('pagination-previous'), $this->pagination()));
    }

    public function goToNext(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('pagination-next'), $this->pagination()));
    }

    public function getPageUrl(int $page): string
    {
        return trim((string) $this->pageLink($page)->getAttribute('href'));
    }

    private function pageLink(int $page): NodeElement
    {
        return $this->pagination()->find('css', $this->testAttribute('pagination-page', (string) $page))
            ?? throw new \RuntimeException(sprintf('The pagination offers no page %d, it offers %s.', $page, implode(', ', $this->getPages())));
    }

    private function pagination(): NodeElement
    {
        return $this->waitForElement($this->testAttribute('pagination'));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(PaginationElement::class, 'CoreShop\Behat\Element\Frontend\PaginationElement');
