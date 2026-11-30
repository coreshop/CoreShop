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

namespace CoreShop\Bundle\PayumBundle\Storage;

use CoreShop\Component\Payment\Model\PaymentInterface;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Payum\Core\Bridge\Doctrine\Storage\DoctrineStorage;

/**
 * Loads payments with a row lock (SELECT ... FOR UPDATE) while a transaction is active.
 *
 * Payum's capture, authorize, notify and after-capture requests run in a transaction
 * (`TransactionListener`). Two of them for the same payment (a notify of the provider arriving
 * while the customer returns from the capture) must not both read the payment in its old state
 * and both apply the same transition: the second request waits for the lock until the first one
 * has committed and then reads the payment as the first one left it.
 */
class LockingStorage extends DoctrineStorage
{
    protected function doFind($id)
    {
        $objectManager = $this->objectManager;
        /** @psalm-var class-string $modelClass */
        $modelClass = $this->modelClass;

        if (
            $objectManager instanceof EntityManagerInterface &&
            is_a($modelClass, PaymentInterface::class, true) &&
            $objectManager->getConnection()->isTransactionActive()
        ) {
            $managed = $objectManager->getUnitOfWork()->tryGetById(
                $id,
                $objectManager->getClassMetadata($modelClass)->rootEntityName,
            );

            if (is_object($managed)) {
                // find() would only lock the row and return the object as it was read before
                $objectManager->refresh($managed, LockMode::PESSIMISTIC_WRITE);

                return $managed;
            }

            return $objectManager->find($modelClass, $id, LockMode::PESSIMISTIC_WRITE);
        }

        return parent::doFind($id);
    }
}
