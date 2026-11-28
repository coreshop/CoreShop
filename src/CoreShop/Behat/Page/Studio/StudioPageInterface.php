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

namespace CoreShop\Behat\Page\Studio;

use FriendsOfBehat\PageObjectExtension\Page\PageInterface;

/**
 * Marker for pages of Pimcore Studio. The CoreShop widgets inside Studio are no pages of their
 * own, they are handled by the elements in {@see \CoreShop\Behat\Element\Studio}.
 */
interface StudioPageInterface extends PageInterface
{
}
