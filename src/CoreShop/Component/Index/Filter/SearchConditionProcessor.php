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

use CoreShop\Component\Index\Condition\ConcatCondition;
use CoreShop\Component\Index\Condition\LikeCondition;
use CoreShop\Component\Index\Listing\ListingInterface;
use CoreShop\Component\Index\Model\FilterConditionInterface;
use CoreShop\Component\Index\Model\FilterInterface;
use Symfony\Component\HttpFoundation\ParameterBag;

class SearchConditionProcessor implements FilterConditionProcessorInterface
{
    public function prepareValuesForRendering(FilterConditionInterface $condition, FilterInterface $filter, ListingInterface $list, array $currentFilter): array
    {
        $objects = $list->load();

        return [
            'type' => 'search',
            'label' => $condition->getLabel(),
            'currentValue' => $currentFilter['searchTerm'],
            'objects' => $objects,
            'fieldName' => $condition->getConfiguration()['name'],
        ];
    }

    public function addCondition(FilterConditionInterface $condition, FilterInterface $filter, ListingInterface $list, array $currentFilter, ParameterBag $parameterBag, bool $isPrecondition = false): array
    {
        $fields = $condition->getConfiguration()['fields'];
        $name = $condition->getConfiguration()['name'];

        $value = $parameterBag->get($name);

        if (empty($value)) {
            $value = $condition->getConfiguration()['searchTerm'];
        }

        $currentFilter['searchTerm'] = $value;

        if ($value === static::EMPTY_STRING) {
            $value = null;
        }

        if (!empty($value) && !empty($fields)) {
            $likeConditions = [];
            $pattern = $condition->getConfiguration()['pattern'];

            foreach ($fields as $field) {
                $likeConditions[] = new LikeCondition($field, $pattern, $value);

                unset($field);
            }

            $concatenator = $condition->getConfiguration()['concatenator'] ?: 'OR';

            // The prefix of a pre-condition belongs to its key in the listing, not to the columns.
            $list->addCondition(new ConcatCondition($name, $concatenator, $likeConditions), $isPrecondition ? 'PRECONDITION_' . $name : $name);
        }

        return $currentFilter;
    }
}
