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

namespace CoreShop\Bundle\IndexBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * A column of an index cannot use a name the worker of the index uses itself (the MySQL worker
 * keeps o_id, active, ... in its main table and oo_id, language and name in its localized table).
 */
final class WorkerReservedIndexColumnNames extends Constraint
{
    public string $message = 'This column name is reserved by the worker.';

    public function getTargets(): string
    {
        return self::PROPERTY_CONSTRAINT;
    }
}
