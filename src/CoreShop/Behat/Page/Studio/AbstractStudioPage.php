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

use CoreShop\Bundle\TestBundle\Page\Studio\AbstractStudioPage as TestKitAbstractStudioPage;

/*
 * Moved to coreshop/test-bundle: {@see \CoreShop\Bundle\TestBundle\Page\Studio\AbstractStudioPage}.
 * The old name keeps working, it is an alias of the new class (declared next to it).
 */
class_exists(TestKitAbstractStudioPage::class);

if (false) {
    /**
     * @deprecated since CoreShop 2026.3.2, use {@see TestKitAbstractStudioPage} of coreshop/test-bundle instead
     */
    abstract class AbstractStudioPage extends TestKitAbstractStudioPage
    {
    }
}
