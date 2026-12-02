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

use FriendsOfBehat\PageObjectExtension\Page\PageInterface;

/**
 * Marker for pages of Pimcore Studio. The CoreShop widgets inside Studio are no pages of their
 * own, they are handled by the elements in {@see \CoreShop\Bundle\TestBundle\Element\Studio} (and the CoreShop-specific elements of the apps).
 */
interface StudioPageInterface extends PageInterface
{
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioPageInterface::class, 'CoreShop\Behat\Page\Studio\StudioPageInterface');
