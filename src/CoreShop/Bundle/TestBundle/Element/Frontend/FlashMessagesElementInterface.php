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

namespace CoreShop\Bundle\TestBundle\Element\Frontend;

/**
 * The flash messages of the current page (`Common/Macro/messages.html.twig`,
 * `data-test-flash-message="<type>"`). Types are the Bootstrap alert types the templates use:
 * `success`, `danger` (error), `info`, `warning`.
 *
 * Messages are rendered on the page that consumes them: global ones (`coreshop_global_*`) by the
 * layout on every page, `success`/`error` only by pages that include
 * `Common/flash_messages.html.twig` (cart, login, account, wishlist, ...); elsewhere they stay
 * queued and show on a later page.
 */
interface FlashMessagesElementInterface
{
    /**
     * @return list<array{type: string, text: string}>
     */
    public function getMessages(): array;

    /**
     * Waits for a message of the type whose text contains `$text`.
     */
    public function waitForMessage(string $type, string $text): void;

    public function hasMessage(string $type, string $text): bool;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FlashMessagesElementInterface::class, 'CoreShop\Behat\Element\Frontend\FlashMessagesElementInterface');
