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

namespace CoreShop\Behat\Element\Studio;

use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class AboutDialogElement extends Element implements AboutDialogElementInterface
{
    use StudioInteractionTrait;

    private const TIMEOUT = 20;

    public function isOpen(): bool
    {
        return $this->hasVisible('css', $this->testId('coreshop-about'));
    }

    public function getVersion(): string
    {
        $version = $this->waitForVisible('css', $this->testId('coreshop-about-version'), null, self::TIMEOUT);

        $this->waitUntil(
            static fn (): bool => '' !== (string) $version->getAttribute('data-coreshop-version'),
            'The dialog did not load the version',
            self::TIMEOUT,
        );

        return trim($version->getText());
    }

    public function close(): void
    {
        $dialog = $this->waitForVisible('css', $this->testId('coreshop-about'), null, self::TIMEOUT);
        $close = $dialog->find('xpath', 'ancestor::*[contains(concat(" ", normalize-space(@class), " "), " ant-modal-content ")]//button[contains(concat(" ", normalize-space(@class), " "), " ant-modal-close ")]');

        if (null === $close) {
            throw new \RuntimeException('The dialog has no close button.');
        }

        $this->clickWhenReady($close);
        $this->waitUntilGone('css', $this->testId('coreshop-about'), null, self::TIMEOUT);
    }
}
