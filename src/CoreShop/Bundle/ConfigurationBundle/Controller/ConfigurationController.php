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

namespace CoreShop\Bundle\ConfigurationBundle\Controller;

use CoreShop\Bundle\ResourceBundle\Controller\ResourceController;
use CoreShop\Component\Configuration\Service\ConfigurationServiceInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigurationController extends ResourceController
{
    public function saveAllAction(Request $request, ConfigurationServiceInterface $configurationService): Response
    {
        $this->isGrantedOr403();

        $values = $this->getParameterFromRequest($request, 'values');
        $values = array_htmlspecialchars($values);

        foreach ($values as $key => $value) {
            $configurationService->set($key, $value);
        }

        return $this->viewHandler->handle(['success' => true]);
    }
}
