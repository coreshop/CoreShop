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

namespace CoreShop\Bundle\TestBundle\Service;

use Behat\Mink\Session;

class JavascriptHelper
{
    /**
     * Waits until the variant selector of the product page (FrontendBundle `scripts/variant.js`) has
     * configured its attribute groups: it sets `window.variantReady` to false while it handles a
     * change and to true when it is done. The storefront has no jQuery any more; the former check of
     * `jQuery.variantReady` never became true and degenerated to a fixed one-second pause.
     *
     * Pages without the storefront scripts (error pages) never set the flag: the wait ends after
     * one second without failing.
     */
    public static function waitForVariantsToBeReady(Session $session): void
    {
        DriverHelper::waitFor($session, 1000, 'true === window.variantReady');
    }
}
