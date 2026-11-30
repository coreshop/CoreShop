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

namespace CoreShop\Behat\Page\Frontend;

use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendPageInterface;

interface CartsListPageInterface extends FrontendPageInterface
{
    public function namedCartIsSelected(string $name = 'default'): bool;

    public function getNamedCartTotal(string $name = 'default'): string;

    public function selectNamedCart(string $name = 'default'): void;

    /**
     * @return list<array{name: string, total: string, selected: string}> the carts of the customer as listed
     */
    public function getNamedCarts(): array;

    public function deleteNamedCart(string $name): void;
}
