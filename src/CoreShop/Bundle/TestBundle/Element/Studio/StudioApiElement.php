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

use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class StudioApiElement extends Element implements StudioApiElementInterface
{
    use StudioInteractionTrait;

    private const API_PATH = '/pimcore-studio/api/';

    /**
     * How much of a response body is kept for the messages of failed assertions.
     */
    private const BODY_EXCERPT = 300;

    public function request(string $method, string $path, ?string $body = null): array
    {
        $response = $this->send($method, $path, $body, self::BODY_EXCERPT);

        return [
            'status' => $response['status'],
            'body' => preg_replace('/\s+/', ' ', $response['body']) ?? '',
        ];
    }

    public function requestComplete(string $method, string $path, ?string $body = null): array
    {
        return $this->send($method, $path, $body, null);
    }

    /**
     * @return array{status: int, body: string}
     */
    private function send(string $method, string $path, ?string $body, ?int $excerpt): array
    {
        $body = null === $body || '' === trim($body) ? null : trim($body);
        $contentType = null;

        if (null !== $body) {
            $contentType = str_starts_with($body, '{') || str_starts_with($body, '[')
                ? 'application/json'
                : 'application/x-www-form-urlencoded';
        }

        /** @var array{status: int|string, body: string} $response */
        $response = $this->getWebDriver()->executeAsyncScript(
            <<<'JS'
                const [method, url, body, contentType, excerpt, done] = arguments;
                const init = { method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };

                if (null !== body) {
                    init.body = body;
                    init.headers['Content-Type'] = contentType;
                }

                fetch(url, init)
                    .then((response) => response.text().then((text) => done({ status: response.status, body: null === excerpt ? text : text.slice(0, excerpt) })))
                    .catch((error) => done({ status: 0, body: String(error) }));
                JS,
            [strtoupper($method), self::API_PATH . ltrim($path, '/'), $body, $contentType, $excerpt],
        );

        return [
            'status' => (int) $response['status'],
            'body' => (string) $response['body'],
        ];
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioApiElement::class, 'CoreShop\Behat\Element\Studio\StudioApiElement');
