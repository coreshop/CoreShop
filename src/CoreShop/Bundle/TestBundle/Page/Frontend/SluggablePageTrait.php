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

namespace CoreShop\Bundle\TestBundle\Page\Frontend;

trait SluggablePageTrait
{
    public function getRouteName(): string
    {
        throw new \InvalidArgumentException('Not supported here');
    }

    protected function getUrl(array $urlParameters = []): string
    {
        throw new \InvalidArgumentException('Not supported here');
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(SluggablePageTrait::class, 'CoreShop\Behat\Page\Frontend\SluggablePageTrait');
