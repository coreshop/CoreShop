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

namespace CoreShop\Behat\Service\Payum\Status;

use CoreShop\Behat\Service\Payum\Status\Action\CaptureAction;
use CoreShop\Behat\Service\Payum\Status\Action\ConvertPaymentAction;
use CoreShop\Behat\Service\Payum\Status\Action\StatusAction;
use Payum\Core\Bridge\Spl\ArrayObject;
use Payum\Core\GatewayFactory;

/**
 * Test gateway (factory "behat_status") whose capture ends in the status the customer chose in the payment settings
 * of the checkout or of the revise page (`outcome`: captured, authorized, pending, failed, cancelled; default
 * captured), without leaving the shop. Exists only in the test environments (Behat services).
 */
class StatusGatewayFactory extends GatewayFactory
{
    public const NAME = 'behat_status';

    public const OUTCOMES = ['captured', 'authorized', 'pending', 'failed', 'cancelled'];

    protected function populateConfig(ArrayObject $config): void
    {
        $config->defaults([
            'payum.factory_name' => self::NAME,
            'payum.factory_title' => 'Behat status',
            'payum.action.capture' => new CaptureAction(),
            'payum.action.status' => new StatusAction(),
            'payum.action.convert_payment' => new ConvertPaymentAction(),
        ]);
    }
}
