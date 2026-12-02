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

use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class FlashMessagesElement extends Element implements FlashMessagesElementInterface
{
    use FrontendInteractionTrait;

    public function getMessages(): array
    {
        $messages = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('flash-message')) as $element) {
            $messages[] = [
                'type' => (string) $element->getAttribute('data-test-flash-message'),
                'text' => $this->textOf($element),
            ];
        }

        return $messages;
    }

    public function waitForMessage(string $type, string $text): void
    {
        try {
            $this->waitUntil(fn (): bool => $this->hasMessage($type, $text), sprintf('There is no %s message "%s"', $type, $text));
        } catch (\RuntimeException $exception) {
            throw new \RuntimeException(sprintf('%s The page shows: %s', $exception->getMessage(), json_encode($this->getMessages(), \JSON_UNESCAPED_UNICODE)), 0, $exception);
        }
    }

    public function hasMessage(string $type, string $text): bool
    {
        foreach ($this->getMessages() as $message) {
            if ($message['type'] === $type && str_contains($message['text'], $text)) {
                return true;
            }
        }

        return false;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FlashMessagesElement::class, 'CoreShop\Behat\Element\Frontend\FlashMessagesElement');
