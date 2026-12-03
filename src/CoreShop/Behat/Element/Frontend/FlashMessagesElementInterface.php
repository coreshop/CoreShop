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

namespace CoreShop\Behat\Element\Frontend;

use CoreShop\Bundle\TestBundle\Element\Frontend\FlashMessagesElementInterface as TestKitFlashMessagesElementInterface;

/*
 * Moved to coreshop/test-bundle: {@see \CoreShop\Bundle\TestBundle\Element\Frontend\FlashMessagesElementInterface}.
 * The old name keeps working, it is an alias of the new class (declared next to it).
 */
class_exists(TestKitFlashMessagesElementInterface::class);

if (false) {
    /**
     * @deprecated since CoreShop 2026.3.2, use {@see TestKitFlashMessagesElementInterface} of coreshop/test-bundle instead
     */
    interface FlashMessagesElementInterface extends TestKitFlashMessagesElementInterface
    {
    }
}
