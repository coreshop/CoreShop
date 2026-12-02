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

namespace CoreShop\Component\Index\Filter;

use CoreShop\Component\Index\Listing\ListingInterface;
use CoreShop\Component\Index\Model\FilterCondition;
use CoreShop\Component\Index\Model\FilterConditionInterface;
use CoreShop\Component\Index\Model\FilterInterface;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use Symfony\Component\HttpFoundation\ParameterBag;

final class NestedFilterConditionProcessor implements FilterConditionProcessorInterface
{
    public function __construct(
        private ServiceRegistryInterface $conditionProcessors,
    ) {
    }

    public function prepareValuesForRendering(FilterConditionInterface $condition, FilterInterface $filter, ListingInterface $list, array $currentFilter): array
    {
        $conditions = $this->getConditions($condition);
        $conditionParams = [];

        foreach ($conditions as $cond) {
            $filterProcessor = $this->conditionProcessors->get($cond->getType());

            if ($filterProcessor instanceof FilterConditionProcessorInterface) {
                $conditionParams[] = $filterProcessor->prepareValuesForRendering(
                    $cond,
                    $filter,
                    $list,
                    $currentFilter,
                );
            }
        }

        return [
            'type' => 'nested',
            'label' => $condition->getLabel(),
            'conditions' => $conditionParams,
        ];
    }

    public function addCondition(FilterConditionInterface $condition, FilterInterface $filter, ListingInterface $list, array $currentFilter, ParameterBag $parameterBag, bool $isPrecondition = false): array
    {
        $conditions = $this->getConditions($condition);

        foreach ($conditions as $cond) {
            $filterProcessor = $this->conditionProcessors->get($cond->getType());

            if ($filterProcessor instanceof FilterConditionProcessorInterface) {
                $currentFilter = $filterProcessor->addCondition(
                    $cond,
                    $filter,
                    $list,
                    $currentFilter,
                    $parameterBag,
                    $isPrecondition,
                );
            }
        }

        return $currentFilter;
    }

    /**
     * The inner conditions are stored in the JSON configuration of the condition: the filter
     * editor saves them as condition objects, they come back from the database as arrays.
     *
     * @return FilterConditionInterface[]
     */
    private function getConditions(FilterConditionInterface $condition): array
    {
        $conditions = [];

        foreach ($condition->getConfiguration()['conditions'] ?? [] as $inner) {
            if (is_array($inner) && isset($inner['type'])) {
                $data = $inner;
                $inner = new FilterCondition();
                $inner->setType($data['type']);
                $inner->setLabel($data['label'] ?? null);
                $inner->setQuantityUnit($data['quantityUnit'] ?? null);
                $inner->setConfiguration($data['configuration'] ?? []);
            }

            if ($inner instanceof FilterConditionInterface) {
                $conditions[] = $inner;
            }
        }

        return $conditions;
    }
}
