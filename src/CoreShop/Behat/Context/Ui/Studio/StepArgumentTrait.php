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

namespace CoreShop\Behat\Context\Ui\Studio;

use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait as TestKitStepArgumentTrait;

/*
 * Moved to coreshop/test-bundle: {@see \CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait}.
 * The old name keeps working, it is an alias of the new class (declared next to it).
 */
class_exists(TestKitStepArgumentTrait::class);

if (false) {
    /**
     * @deprecated since CoreShop 2026.3.2, use {@see TestKitStepArgumentTrait} of coreshop/test-bundle instead
     */
    trait StepArgumentTrait
    {
        use TestKitStepArgumentTrait;
    }
}
