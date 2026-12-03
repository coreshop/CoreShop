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

namespace CoreShop\Behat\Service\Payum\Status\Form;

use Symfony\Component\Form\AbstractType;

/**
 * The gateway "behat_status" has nothing to configure; registering a configuration type makes it a gateway
 * factory CoreShop knows (coreshop.gateway_factories), which payment settings forms need.
 */
final class StatusGatewayConfigurationType extends AbstractType
{
    public function getBlockPrefix(): string
    {
        return 'coreshop_behat_status_gateway_configuration';
    }
}
