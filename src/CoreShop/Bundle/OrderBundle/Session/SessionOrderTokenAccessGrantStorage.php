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

namespace CoreShop\Bundle\OrderBundle\Session;

use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\OrderTokenAccessGrantStorageInterface;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Keeps the grants of {@see \CoreShop\Component\Order\OrderTokenAccessInterface::grant()} in the session of the
 * visitor. Reading never starts a session: a visitor without one has no grant.
 */
final class SessionOrderTokenAccessGrantStorage implements OrderTokenAccessGrantStorageInterface
{
    public function __construct(
        private RequestStack $requestStack,
        private string $sessionKeyName = 'coreshop.order_token_access',
    ) {
    }

    public function store(OrderInterface $order, int $grantedAt): void
    {
        $session = $this->getSession();

        if (null === $session || null === $order->getId()) {
            return;
        }

        $grants = $session->get($this->sessionKeyName, []);
        $grants = is_array($grants) ? $grants : [];
        $grants[(int) $order->getId()] = $grantedAt;

        $session->set($this->sessionKeyName, $grants);
    }

    public function getGrantedAt(OrderInterface $order): ?int
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request || !$request->hasPreviousSession()) {
            return null;
        }

        $grants = $this->getSession()?->get($this->sessionKeyName, []);
        $grantedAt = is_array($grants) ? ($grants[(int) $order->getId()] ?? null) : null;

        return is_int($grantedAt) ? $grantedAt : null;
    }

    private function getSession(): ?SessionInterface
    {
        try {
            return $this->requestStack->getSession();
        } catch (SessionNotFoundException) {
            return null;
        }
    }
}
