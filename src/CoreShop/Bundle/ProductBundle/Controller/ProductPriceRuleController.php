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

namespace CoreShop\Bundle\ProductBundle\Controller;

use CoreShop\Bundle\ResourceBundle\Controller\ResourceController;
use CoreShop\Bundle\ResourceBundle\Form\Registry\FormTypeRegistryInterface;
use CoreShop\Bundle\RuleBundle\Collector\ConditionMetaCollector;
use CoreShop\Bundle\StudioFormBundle\Form\Schema\RuleFormSchemaCollector;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductPriceRuleController extends ResourceController
{
    public function getConfigAction(
        Request $request,
        #[Autowire(service: 'coreshop.form_registry.product_price_rule.conditions')]
        FormTypeRegistryInterface $conditionFormRegistry,
        #[Autowire(service: 'coreshop.form_registry.product_price_rule.actions')]
        FormTypeRegistryInterface $actionFormRegistry,
        #[Autowire(service: 'coreshop.registry.product_price_rule.conditions')]
        ServiceRegistryInterface $conditionRegistry,
        ConditionMetaCollector $conditionMetaCollector,
        // Provided by CoreShopStudioFormBundle, which is only registered when
        // Pimcore Studio is installed — null on classic-admin-only setups.
        ?RuleFormSchemaCollector $schemaCollector = null,
    ): Response {
        $this->isGrantedOr403();

        $actions = $this->getConfigActions();
        $conditions = $this->getConfigConditions();

        $payload = [
            'actions' => array_keys($actions),
            'conditions' => array_keys($conditions),
            'conditionMeta' => $conditionMetaCollector->collect($conditionRegistry, array_keys($conditions)),
        ];

        if (null !== $schemaCollector) {
            $conditionSchemas = $schemaCollector->collectSchemasWithTypeMap($conditionFormRegistry, array_keys($conditions));
            $actionSchemas = $schemaCollector->collectSchemasWithTypeMap($actionFormRegistry, array_keys($actions));

            $payload['schemas'] = array_merge(
                $conditionSchemas['schemas'],
                $actionSchemas['schemas'],
            );
            $payload['conditionSchemaByType'] = $conditionSchemas['schemaByType'];
            $payload['actionSchemaByType'] = $actionSchemas['schemaByType'];
        }

        return $this->viewHandler->handle($payload);
    }

    /**
     * @return array<string, string>
     */
    protected function getConfigActions(): array
    {
        return $this->getParameter('coreshop.product_price_rule.actions');
    }

    /**
     * @return array<string, string>
     */
    protected function getConfigConditions(): array
    {
        return $this->getParameter('coreshop.product_price_rule.conditions');
    }
}
