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

namespace CoreShop\Component\Order;

use CoreShop\Component\Order\Model\OrderInterface;

/**
 * Remembers for the current visitor (their session) which orders {@see OrderTokenAccessInterface::grant()} was
 * called for, and when.
 */
interface OrderTokenAccessGrantStorageInterface
{
    public function store(OrderInterface $order, int $grantedAt): void;

    /**
     * The timestamp of the grant of the current visitor for the order, null without one.
     */
    public function getGrantedAt(OrderInterface $order): ?int;
}
