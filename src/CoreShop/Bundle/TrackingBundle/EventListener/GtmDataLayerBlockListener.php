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

namespace CoreShop\Bundle\TrackingBundle\EventListener;

use CoreShop\Bundle\TrackingBundle\GoogleMarketing\SiteId\SiteIdProvider;
use CoreShop\Bundle\TrackingBundle\GoogleMarketing\Tracker\TrackerInterface as GoogleTrackerInterface;
use CoreShop\Bundle\TrackingBundle\Tracker\Google\TagManager\CodeTracker;
use Pimcore\Http\Request\Resolver\PimcoreContextResolver;
use Pimcore\Http\ResponseHelper;
use Pimcore\Tool;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Puts the code of the e-commerce trackers into the head of the page: the data layer pushes of the Tag Manager
 * trackers (CodeTracker) and the gtag()/ga()/dataLayer calls of the Google Analytics trackers (GoogleMarketing
 * Tracker, with the queue stubs of Google's snippets; the project loads the libraries with its own ids).
 *
 * Code tracked in a request that redirects (adding to or removing from the cart) is kept in the session's flash
 * bag and put into the next page, which the browser shows: a redirect is never rendered.
 */
class GtmDataLayerBlockListener
{
    public const string FLASH_KEY = 'coreshop_tracking_code';

    private const string GOOGLE_QUEUE_STUBS = <<<'JS'
window.dataLayer = window.dataLayer || [];
window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
window.ga = window.ga || function () { (window.ga.q = window.ga.q || []).push(arguments); };
window.ga.l = window.ga.l || +new Date();
JS;

    public function __construct(
        protected PimcoreContextResolver $pimcoreContextResolver,
        protected ResponseHelper $responseHelper,
        protected SiteIdProvider $siteIdProvider,
        protected CodeTracker $codeTracker,
        protected ?GoogleTrackerInterface $googleTracker = null,
    ) {
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest()) {
            return;
        }

        if (!$this->pimcoreContextResolver->matchesPimcoreContext($request, PimcoreContextResolver::CONTEXT_DEFAULT)) {
            return;
        }

        /**
         * @psalm-suppress InternalMethod
         */
        if (!Tool::useFrontendOutputFilters()) {
            return;
        }

        $serverVars = $event->getRequest()->server;
        if ($serverVars->get('HTTP_X_PURPOSE') === 'preview') {
            return;
        }

        $response = $event->getResponse();
        $code = $this->generateTrackedCode($request);

        if ($response->isRedirection()) {
            if ('' !== $code && null !== $flashBag = $this->getFlashBag($request, true)) {
                $flashBag->add(self::FLASH_KEY, $code);
            }

            return;
        }

        /**
         * @psalm-suppress InternalMethod
         */
        if (!$this->responseHelper->isHtmlResponse($response)) {
            return;
        }

        $content = $response->getContent();

        if (false === $content) {
            return;
        }

        $codeOfRedirects = $this->getFlashBag($request, false)?->get(self::FLASH_KEY) ?? [];
        $code = trim(implode("\n", [...$codeOfRedirects, $code]));

        if ('' === $code) {
            return;
        }

        $headEndPosition = stripos($content, '</head>');
        if ($headEndPosition !== false) {
            $content = substr_replace($content, '<script>' . "\n" . $code . "\n" . '</script>' . "\n" . '</head>', $headEndPosition, 7);
        }

        $response->setContent($content);
    }

    private function generateTrackedCode(Request $request): string
    {
        $parts = [];

        foreach ($this->codeTracker->getBlocks() as $code) {
            $parts[] = (string) $code;
        }

        $googleCode = $this->googleTracker?->generateCode($this->siteIdProvider->getForRequest($request));

        if (null !== $googleCode && '' !== trim($googleCode)) {
            $parts[] = self::GOOGLE_QUEUE_STUBS . "\n" . $googleCode;
        }

        return trim(implode("\n", $parts));
    }

    /**
     * The flash bag of the visitor's session; without a session only when the code of a redirect has to be kept
     * (a page view without session must not start one).
     */
    private function getFlashBag(Request $request, bool $start): ?FlashBagInterface
    {
        if (!$request->hasSession() || (!$start && !$request->hasPreviousSession() && !$request->getSession()->isStarted())) {
            return null;
        }

        $session = $request->getSession();

        return $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag() : null;
    }
}
