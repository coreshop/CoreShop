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

namespace CoreShop\Behat\Service\Tracking;

use CoreShop\Bundle\TrackingBundle\Tracker\Google\AnalyticsEnhancedEcommerce;
use CoreShop\Bundle\TrackingBundle\Tracker\Google\GlobalSiteTagEnhancedEcommerce;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use CoreShop\Component\Tracking\Tracker\TrackerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Test environments only (the web server of the test environments imports the Behat services): the e-commerce
 * trackers a storefront request uses come from the cookie `coreshop_behat_trackers` (comma separated tracker
 * types, e.g. "google-analytics-4"); all others are disabled for that request. Without the cookie the configuration
 * (core_shop_tracking.trackers, all disabled by default) applies. The Google Analytics settings of a site are gone
 * with Pimcore's marketing bundle: "google-gtag-enhanced-ecommerce" gets the gtag mode it needs
 * (`gtagcode`), "google-analytics-enhanced-ecommerce" the analytics.js mode.
 */
final class TrackerSwitch implements EventSubscriberInterface
{
    public const COOKIE = 'coreshop_behat_trackers';

    private const GTAG_TRACKER = 'google-gtag-enhanced-ecommerce';

    public function __construct(
        private ServiceRegistryInterface $trackerRegistry,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['switchTrackers', 1000],
        ];
    }

    public function switchTrackers(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !$event->getRequest()->cookies->has(self::COOKIE)) {
            return;
        }

        $enabled = array_filter(array_map('trim', explode(',', (string) $event->getRequest()->cookies->get(self::COOKIE))));

        /** @var TrackerInterface $tracker */
        foreach ($this->trackerRegistry->all() as $type => $tracker) {
            $tracker->setEnabled(in_array($type, $enabled, true));

            if ($tracker instanceof GlobalSiteTagEnhancedEcommerce || $tracker instanceof AnalyticsEnhancedEcommerce) {
                $tracker->setConfigResolver(new ConfigResolver(in_array(self::GTAG_TRACKER, $enabled, true)));
            }
        }
    }
}
