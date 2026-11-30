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

namespace CoreShop\Bundle\IndexBundle\Condition\OpenSearch;

use CoreShop\Bundle\IndexBundle\Worker\OpenSearchWorker;
use CoreShop\Component\Index\Condition\ConditionInterface;
use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Index\Worker\OpenSearchWorkerInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;

/**
 * Field names and values of a condition in the documents of an OpenSearch index.
 *
 * Every condition resolves its own field: a ConcatCondition passes its parameters on to the
 * conditions it combines (a search on "q" combines LIKEs on "internalName", ...), so the field name
 * of the outer condition (params "mappedFieldName") must not be used for the inner ones.
 *
 * Parameters (OpenSearchWorker::renderCondition(), OpenSearchWorker\Listing):
 * - index: the index, to resolve localized fields ("name" -> "name.en") and the type of a field
 * - locale: the language of localized fields (default: Pimcore's default language)
 * - relation: true for the conditions on the nested "_relations" documents
 */
trait OpenSearchFieldTrait
{
    protected function getFieldPath(WorkerInterface $worker, ConditionInterface $condition, array $params): string
    {
        if ($params['relation'] ?? false) {
            return '_relations.' . $condition->getFieldName();
        }

        $index = $params['index'] ?? null;

        if ($worker instanceof OpenSearchWorker && $index instanceof IndexInterface) {
            return $worker->getFieldPath($index, $condition->getFieldName(), $params['locale'] ?? null);
        }

        return $params['mappedFieldName'] ?? $condition->getFieldName();
    }

    protected function getFieldType(WorkerInterface $worker, ConditionInterface $condition, array $params): ?string
    {
        $index = $params['index'] ?? null;

        if (!$worker instanceof OpenSearchWorker || !$index instanceof IndexInterface) {
            return null;
        }

        $fieldName = ($params['relation'] ?? false) ? '_relations.' . $condition->getFieldName() : $condition->getFieldName();

        return $worker->getFieldType($index, $fieldName);
    }

    /**
     * The filter processors pass values as strings, the way the MySQL worker compares them
     * (a boolean is "1" or ""). OpenSearch only accepts true/false for a boolean field.
     */
    protected function castValue(?string $fieldType, mixed $value): mixed
    {
        if (OpenSearchWorkerInterface::FIELD_TYPE_BOOLEAN === $fieldType && !\is_bool($value)) {
            return (bool) filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
        }

        return $value;
    }
}
