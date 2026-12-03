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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;

/**
 * Another window size for the storefront (a phone), reset to the size of the profile after the scenario.
 */
final class ViewportContext implements Context
{
    public const PHONE = [390, 844];

    public const DESKTOP = [1200, 1000];

    private bool $resized = false;

    public function __construct(
        private StorefrontPageInterface $storefrontPage,
    ) {
    }

    /**
     * A phone (390 x 844 CSS pixels: Bootstrap's "xs" layout with the collapsed navigation) or a desktop window
     * (1200 x 1000, the size of the Behat profiles).
     */
    #[Given('/^I use the storefront on a (phone|desktop)$/')]
    public function iUseTheStorefrontOn(string $device): void
    {
        [$width, $height] = 'phone' === $device ? self::PHONE : self::DESKTOP;

        $this->storefrontPage->resizeWindow($width, $height);
        $this->resized = true;
    }

    #[AfterScenario]
    public function resetTheWindowSize(): void
    {
        if (!$this->resized) {
            return;
        }

        $this->resized = false;

        try {
            $this->storefrontPage->resizeWindow(...self::DESKTOP);
        } catch (\Throwable) {
            // the browser is gone (failed scenario); the next one starts a new one with the profile's size
        }
    }
}
