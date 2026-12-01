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

namespace CoreShop\Component\Index\Worker;

use CoreShop\Component\Index\Model\IndexColumnInterface;
use CoreShop\Component\Index\Model\IndexInterface;

/**
 * A worker that keeps data of its own next to the columns of an index (the id of the object, its
 * name, ...) tells which column names it uses, so that an index column cannot take one of them.
 */
interface WorkerReservedColumnNamesInterface
{
    /**
     * The column names the given column of the index must not use: the names the worker (and the
     * extensions of the index) use themselves where the column ends up.
     *
     * @return string[]
     */
    public function getReservedColumnNames(IndexInterface $index, IndexColumnInterface $column): array;
}
