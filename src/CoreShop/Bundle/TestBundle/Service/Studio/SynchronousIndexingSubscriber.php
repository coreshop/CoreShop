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

namespace CoreShop\Bundle\TestBundle\Service\Studio;

use Pimcore\Bundle\GenericDataIndexBundle\Service\SearchIndex\IndexQueue\SynchronousProcessingServiceInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Pimcore Studio reads its trees and object listings from the Generic Data Index, which is
 * updated by a messenger worker. There is no worker while the Studio scenarios run, so requests
 * of Studio update the index right away instead: what a scenario saves in the UI is listed by
 * the next request.
 *
 * Only registered in the test environment, and only active for Studio's own requests.
 */
final class SynchronousIndexingSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SynchronousProcessingServiceInterface $synchronousProcessing,
        private string $studioUrlPath,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 512],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (str_starts_with($event->getRequest()->getPathInfo(), $this->studioUrlPath)) {
            $this->synchronousProcessing->enable();
        }
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(SynchronousIndexingSubscriber::class, 'CoreShop\Behat\Service\Studio\SynchronousIndexingSubscriber');
