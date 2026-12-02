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

namespace CoreShop\Bundle\TestBundle\Context\Hook;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\AfterStepScope;
use Behat\Hook\AfterStep;
use CoreShop\Bundle\TestBundle\Service\Studio\ClassIndexInitializer;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Bundle\GenericDataIndexBundle\Service\SearchIndex\IndexQueue\SynchronousProcessingServiceInterface;
use Pimcore\Cache\RuntimeCache;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The Studio UI changes data through the web server, behind the back of this process: entities
 * and objects a scenario has loaded before (its fixtures) would be served from Doctrine's
 * identity map and Pimcore's runtime cache with their old values. Forgetting them after every
 * action ("When" step) makes the assertions that follow read what really is in the database.
 *
 * Entities taken from the shared storage are detached afterwards: set up fixtures before the
 * first action, not after it.
 *
 * Studio lists objects from the Generic Data Index. No messenger worker runs during the
 * scenarios, so this process indexes synchronously: fixtures are listed as soon as they are
 * created, and the objects purged before a scenario are gone from the index as well. The web
 * server does the same, see {@see \CoreShop\Bundle\TestBundle\Service\Studio\SynchronousIndexingSubscriber}.
 * Synchronous indexing needs the index of every class: the ones still missing (classes installed after the
 * index was built) are created first, see {@see ClassIndexInitializer}.
 */
final class StudioStateContext implements Context
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        SynchronousProcessingServiceInterface $synchronousProcessing,
        KernelInterface $kernel,
        ?ClassIndexInitializer $classIndexInitializer = null,
    ) {
        // Not a hook: both have to be in place before the purge hooks of the other contexts run.
        // Pimcore dispatches its element events through the kernel it knows, and Behat boots more
        // than one: without pointing Pimcore at this one, the purge would notify the subscribers
        // of another container, whose indexing is still asynchronous — and the queue it fills is
        // emptied by the database purge. The purged objects would stay in the index for good.
        \Pimcore::setKernel($kernel);
        $synchronousProcessing->enable();
        $classIndexInitializer?->initialize();
    }

    #[AfterStep]
    public function forgetLoadedData(AfterStepScope $scope): void
    {
        if ('When' !== $scope->getStep()->getKeywordType()) {
            return;
        }

        $this->entityManager->clear();
        RuntimeCache::clear();
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioStateContext::class, 'CoreShop\Behat\Context\Hook\StudioStateContext');
