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

use CoreShop\Component\Index\Condition\ConditionInterface;
use CoreShop\Component\Index\Condition\DynamicRendererInterface;
use CoreShop\Component\Index\Condition\InArrayCondition;
use CoreShop\Component\Index\Condition\InCondition;
use CoreShop\Component\Index\Condition\NotInArrayCondition;
use CoreShop\Component\Index\Condition\NotInCondition;
use CoreShop\Component\Index\Worker\OpenSearchWorkerInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use Webmozart\Assert\Assert;

class InRenderer implements DynamicRendererInterface
{
    use OpenSearchFieldTrait;

    public function render(WorkerInterface $worker, ConditionInterface $condition, array $params = []): array
    {
        /**
         * @var InCondition|InArrayCondition $condition
         */
        Assert::isInstanceOfAny($condition, [InCondition::class, InArrayCondition::class]);

        if ($condition instanceof InCondition) {
            $values = $condition->getValues();
        } else {
            $values = $condition->getValue();
        }

        $fieldName = $this->getFieldPath($worker, $condition, $params);
        $fieldType = $this->getFieldType($worker, $condition, $params);

        if (count($values) === 0) {
            return [];
        }

        $values = array_values(array_map(fn ($value): mixed => $this->castValue($fieldType, $value), $values));

        $conditionType = ($condition instanceof NotInCondition || $condition instanceof NotInArrayCondition) ? 'must_not' : 'must';

        return [
            $conditionType => [
                'terms' => [
                    $fieldName => $values,
                ],
            ],
        ];
    }

    public function supports(WorkerInterface $worker, ConditionInterface $condition): bool
    {
        return $worker instanceof OpenSearchWorkerInterface && ($condition instanceof InCondition || $condition instanceof InArrayCondition);
    }
}
