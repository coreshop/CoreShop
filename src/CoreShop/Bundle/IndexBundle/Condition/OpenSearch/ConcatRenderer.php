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

use CoreShop\Component\Index\Condition\ConcatCondition;
use CoreShop\Component\Index\Condition\ConditionInterface;
use CoreShop\Component\Index\Condition\ConditionRendererInterface;
use CoreShop\Component\Index\Condition\DynamicRendererInterface;
use CoreShop\Component\Index\Worker\OpenSearchWorkerInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use Webmozart\Assert\Assert;

/**
 * The combined conditions as one bool query: AND as "filter" clauses, OR as "should" clauses of
 * which one has to match. Each rendered condition ({"must": ...}, {"must_not": ...}, ...) becomes a
 * bool query of its own, so a negated condition stays negated inside an OR.
 */
class ConcatRenderer implements DynamicRendererInterface
{
    public function __construct(
        private ConditionRendererInterface $renderer,
    ) {
    }

    public function render(WorkerInterface $worker, ConditionInterface $condition, array $params = []): array
    {
        /**
         * @var ConcatCondition $condition
         */
        Assert::isInstanceOf($condition, ConcatCondition::class);

        $queries = [];

        foreach ($condition->getConditions() as $subCondition) {
            /**
             * @var ConditionInterface $subCondition
             */
            Assert::isInstanceOf($subCondition, ConditionInterface::class);

            $rendered = $this->renderer->render($worker, $subCondition, $params);
            $query = [];

            foreach (\is_array($rendered) ? $rendered : [] as $occurrence => $clause) {
                if (\in_array($occurrence, ['must', 'must_not', 'should', 'filter'], true)) {
                    $query[$occurrence][] = $clause;
                }
            }

            if ([] !== $query) {
                $queries[] = ['bool' => $query];
            }
        }

        if ([] === $queries) {
            return [];
        }

        if ('OR' === strtoupper(trim($condition->getOperator()))) {
            return [
                'filter' => [
                    'bool' => [
                        'should' => $queries,
                        'minimum_should_match' => 1,
                    ],
                ],
            ];
        }

        return [
            'filter' => [
                'bool' => [
                    'filter' => $queries,
                ],
            ],
        ];
    }

    public function supports(WorkerInterface $worker, ConditionInterface $condition): bool
    {
        return $worker instanceof OpenSearchWorkerInterface && $condition instanceof ConcatCondition;
    }
}
