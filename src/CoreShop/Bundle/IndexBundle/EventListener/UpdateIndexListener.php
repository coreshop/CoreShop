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

namespace CoreShop\Bundle\IndexBundle\EventListener;

use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;

/**
 * Renames the structures of an index (tables, views) when the index gets renamed.
 *
 * The rename is only recorded while the entity is updated and run after the flush: renaming
 * tables is DDL, which commits the transaction of the flush implicitly in MySQL, so the commit of
 * the flush failed ("There is no active transaction") and renaming an index was not possible.
 */
final class UpdateIndexListener
{
    /**
     * @var list<array{0: IndexInterface, 1: string, 2: string}>
     */
    private array $pendingRenames = [];

    public function __construct(
        private ServiceRegistryInterface $workerServiceRegistry,
    ) {
    }

    public function preFlush(): void
    {
        $this->pendingRenames = [];
    }

    public function onClear(): void
    {
        $this->pendingRenames = [];
    }

    public function onPreUpdate(IndexInterface $index, PreUpdateEventArgs $event): void
    {
        if (!$event->hasChangedField('name')) {
            return;
        }

        $this->pendingRenames[] = [$index, (string) $event->getOldValue('name'), (string) $event->getNewValue('name')];
    }

    public function postFlush(): void
    {
        $renames = $this->pendingRenames;
        $this->pendingRenames = [];

        foreach ($renames as [$index, $oldName, $newName]) {
            $workerType = $index->getWorker();

            if (!$this->workerServiceRegistry->has($workerType)) {
                throw new \InvalidArgumentException(sprintf('%s Worker not found', $workerType));
            }

            /**
             * @var WorkerInterface $worker
             */
            $worker = $this->workerServiceRegistry->get($workerType);

            $worker->renameIndexStructures($index, $oldName, $newName);
        }
    }
}
