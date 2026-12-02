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
use CoreShop\Component\Index\Condition\CompareCondition;
use CoreShop\Component\Index\Condition\ConditionInterface;
use CoreShop\Component\Index\Condition\DynamicRendererInterface;
use CoreShop\Component\Index\Condition\IsCondition;
use CoreShop\Component\Index\Worker\WorkerInterface;
use Webmozart\Assert\Assert;

/**
 * IsCondition and the comparisons (CompareCondition: MatchCondition "=", NotMatchCondition "<>",
 * GreaterThanCondition, ...).
 */
class IsRenderer implements DynamicRendererInterface
{
    use OpenSearchFieldTrait;

    private const array RANGE_OPERATORS = [
        '>' => 'gt',
        '>=' => 'gte',
        '<' => 'lt',
        '<=' => 'lte',
    ];

    public function render(WorkerInterface $worker, ConditionInterface $condition, array $params = []): array
    {
        /**
         * @var IsCondition|CompareCondition $condition
         */
        Assert::isInstanceOfAny($condition, [IsCondition::class, CompareCondition::class]);

        $fieldName = $this->getFieldPath($worker, $condition, $params);
        $value = $this->castValue($this->getFieldType($worker, $condition, $params), $condition->getValue());
        $operator = $condition instanceof CompareCondition ? trim($condition->getOperator()) : '=';

        if (isset(self::RANGE_OPERATORS[$operator])) {
            return [
                'filter' => [
                    'range' => [
                        $fieldName => [self::RANGE_OPERATORS[$operator] => $value],
                    ],
                ],
            ];
        }

        return [
            \in_array($operator, ['<>', '!='], true) ? 'must_not' : 'must' => [
                'term' => [
                    $fieldName => $value,
                ],
            ],
        ];
    }

    public function supports(WorkerInterface $worker, ConditionInterface $condition): bool
    {
        return $worker instanceof OpenSearchWorker && ($condition instanceof IsCondition || $condition instanceof CompareCondition);
    }
}
