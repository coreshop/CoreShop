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

namespace CoreShop\Bundle\TestBundle\Page\Studio;

use FriendsOfBehat\PageObjectExtension\Page\Page;
use FriendsOfBehat\PageObjectExtension\Page\UnexpectedPageException;

/**
 * Studio's routes are registered without names, so its pages are addressed by path below the
 * Studio mount point (`pimcore_studio_ui.url_path`, `/pimcore-studio` by default).
 */
abstract class AbstractStudioPage extends Page implements StudioPageInterface
{
    use StudioInteractionTrait;

    public const STUDIO_PATH = '/pimcore-studio';

    abstract protected function getPath(): string;

    /**
     * @param array<string, mixed> $urlParameters
     */
    protected function getUrl(array $urlParameters = []): string
    {
        return rtrim((string) $this->getParameter('base_url'), '/') . self::STUDIO_PATH . $this->getPath();
    }

    /**
     * Studio's client side router may append a trailing slash or a query string, the path is
     * what identifies the page.
     *
     * @param array<string, mixed> $urlParameters
     */
    protected function verifyUrl(array $urlParameters = []): void
    {
        $expected = rtrim((string) parse_url($this->getUrl($urlParameters), \PHP_URL_PATH), '/');
        $current = rtrim((string) parse_url($this->getSession()->getCurrentUrl(), \PHP_URL_PATH), '/');

        if ($expected !== $current) {
            throw new UnexpectedPageException(sprintf('Expected to be on "%s" but found "%s" instead', $expected, $this->getSession()->getCurrentUrl()));
        }
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(AbstractStudioPage::class, 'CoreShop\Behat\Page\Studio\AbstractStudioPage');
