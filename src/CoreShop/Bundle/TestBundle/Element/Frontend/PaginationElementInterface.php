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

/**
 * The pagination of listings (`Common/paginator.html.twig`: category, search). It is only
 * rendered when there is more than one page.
 */
interface PaginationElementInterface
{
    public function isShown(): bool;

    /**
     * @return list<int> the page numbers offered
     */
    public function getPages(): array;

    public function getCurrentPage(): ?int;

    public function hasPrevious(): bool;

    public function hasNext(): bool;

    public function goToPage(int $page): void;

    public function goToPrevious(): void;

    public function goToNext(): void;

    /**
     * The address a page number links to (page 1 has no `page` parameter).
     */
    public function getPageUrl(int $page): string;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(PaginationElementInterface::class, 'CoreShop\Behat\Element\Frontend\PaginationElementInterface');
