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

namespace CoreShop\Bundle\FrontendBundle\EventListener;

use Pimcore\Bundle\CoreBundle\EventListener\Frontend\FullPageCacheListener;
use Pimcore\Config;
use Pimcore\Http\Request\Resolver\PimcoreContextResolver;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Keeps pages that show the visitor's state out of Pimcore's full page cache.
 *
 * Pimcore caches every GET page of the default context by host and URI and only skips visitors whose PHP session
 * ($_SESSION) holds data. Storefront pages depend on more than that: the cart, the customer, flash messages, CSRF
 * tokens, the currency (cookie) and the remember-me login (cookie, no session yet on the first request). This
 * listener uses Pimcore's own switch (FullPageCacheListener::disable(), which also sends the reason in the header
 * X-Pimcore-Output-Cache-Disable-Reason):
 *
 * - before Pimcore looks up the cache (kernel.request, priority 125: after the session listener, before Pimcore's
 *   lookup at 120): a request with a cookie of `excluded_cookies` or a session that holds data is neither served
 *   from the cache nor stored;
 * - before Pimcore stores the page (kernel.response, priority -110: before Pimcore at -120): pages of the routes in
 *   `excluded_routes` (login, register, cart, checkout, account, wishlist, quotes, payment, ...), pages of a logged-in
 *   user and pages whose request put data into the session are never stored.
 *
 * The session is read through the Session API, so this works with every session storage (Pimcore's own check reads
 * $_SESSION, which only the native storage fills).
 */
final class FullPageCacheExclusionListener
{
    /**
     * @param string[] $excludedRoutes
     * @param string[] $excludedCookies
     */
    public function __construct(
        private FullPageCacheListener $fullPageCacheListener,
        private PimcoreContextResolver $pimcoreContextResolver,
        private Config $config,
        private array $excludedRoutes,
        private array $excludedCookies,
        private ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->isActive($event->getRequest())) {
            return;
        }

        $request = $event->getRequest();

        foreach (array_keys($request->cookies->all()) as $cookie) {
            if ($this->matches((string) $cookie, $this->excludedCookies)) {
                $this->fullPageCacheListener->disable(sprintf('CoreShop: the cookie "%s" holds the visitor\'s state', $cookie));

                return;
            }
        }

        if ($request->hasPreviousSession() && $this->sessionHoldsData($request)) {
            $this->fullPageCacheListener->disable('CoreShop: the session holds the visitor\'s state');
        }
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->isActive($event->getRequest())) {
            return;
        }

        $request = $event->getRequest();
        $route = (string) $request->attributes->get('_route', '');

        if ('' !== $route && $this->matches($route, $this->excludedRoutes)) {
            $this->fullPageCacheListener->disable(sprintf('CoreShop: the page of the route "%s" depends on the visitor', $route));

            return;
        }

        if (null !== $this->tokenStorage?->getToken()?->getUser()) {
            $this->fullPageCacheListener->disable('CoreShop: a user is logged in');

            return;
        }

        if ($request->hasSession() && $request->getSession()->isStarted() && $this->sessionHoldsData($request)) {
            $this->fullPageCacheListener->disable('CoreShop: the session holds the visitor\'s state');
        }
    }

    private function isActive(Request $request): bool
    {
        if (!$this->fullPageCacheListener->isEnabled()) {
            return false;
        }

        if (!$this->pimcoreContextResolver->matchesPimcoreContext($request, PimcoreContextResolver::CONTEXT_DEFAULT)) {
            return false;
        }

        $config = $this->config['full_page_cache'] ?? null;

        return is_array($config) && !empty($config['enabled']);
    }

    private function sessionHoldsData(Request $request): bool
    {
        $session = $request->getSession();

        if ([] !== $session->all()) {
            return true;
        }

        return $session instanceof FlashBagAwareSessionInterface && [] !== $session->getFlashBag()->peekAll();
    }

    /**
     * @param string[] $patterns
     */
    private function matches(string $name, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $name)) {
                return true;
            }
        }

        return false;
    }
}
