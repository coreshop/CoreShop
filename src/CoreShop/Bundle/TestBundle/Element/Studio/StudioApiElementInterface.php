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

namespace CoreShop\Bundle\TestBundle\Element\Studio;

/**
 * Requests to the Studio API sent from the browser, with the session of the user who is logged in:
 * what a user could do without the UI (a hand-written request, a deep link the UI does not offer).
 */
interface StudioApiElementInterface
{
    /**
     * Sends a request below `/pimcore-studio/api/` and returns its status and the beginning of its
     * body (whitespace collapsed). A body that starts with "{" or "[" is sent as JSON, any other body
     * as a form (`key=value&key=value`).
     *
     * @return array{status: int, body: string}
     */
    public function request(string $method, string $path, ?string $body = null): array;

    /**
     * Like {@see self::request()}, with the complete body as it was answered.
     *
     * @return array{status: int, body: string}
     */
    public function requestComplete(string $method, string $path, ?string $body = null): array;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioApiElementInterface::class, 'CoreShop\Behat\Element\Studio\StudioApiElementInterface');
