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
use CoreShop\Component\Index\Condition\LikeCondition;
use CoreShop\Component\Index\Condition\NotLikeCondition;
use CoreShop\Component\Index\Worker\OpenSearchWorkerInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use Webmozart\Assert\Assert;

/**
 * LIKE as a case-insensitive wildcard query, like MySQL's LIKE with its default collation.
 *
 * A keyword field is matched as a whole ("*,red,*" on ",blue,red,"). A text field is analyzed into
 * words: every word of the value has to match a word of the field ("sneaker" finds "Sneaker Red").
 */
class LikeRenderer implements DynamicRendererInterface
{
    use OpenSearchFieldTrait;

    public function render(WorkerInterface $worker, ConditionInterface $condition, array $params = []): array
    {
        /**
         * @var LikeCondition $condition
         */
        Assert::isInstanceOf($condition, LikeCondition::class);

        $fieldName = $this->getFieldPath($worker, $condition, $params);
        $value = $condition->getValue();
        $pattern = $condition->getPattern();

        $terms = [$value];

        if (OpenSearchWorkerInterface::FIELD_TYPE_TEXT === $this->getFieldType($worker, $condition, $params)) {
            $terms = preg_split('/\s+/u', trim($value), -1, \PREG_SPLIT_NO_EMPTY) ?: [''];
        }

        $queries = [];

        foreach ($terms as $term) {
            $queries[] = [
                'wildcard' => [
                    $fieldName => [
                        'value' => $this->applyPattern($this->escape($term), $pattern),
                        'case_insensitive' => true,
                    ],
                ],
            ];
        }

        $query = 1 === \count($queries) ? $queries[0] : ['bool' => ['filter' => $queries]];

        return [
            $condition instanceof NotLikeCondition ? 'must_not' : 'filter' => $query,
        ];
    }

    public function supports(WorkerInterface $worker, ConditionInterface $condition): bool
    {
        return $worker instanceof OpenSearchWorkerInterface && $condition instanceof LikeCondition;
    }

    private function applyPattern(string $value, ?string $pattern): string
    {
        return match ($pattern) {
            'both' => '*' . $value . '*',
            'left' => '*' . $value,
            'right' => $value . '*',
            default => $value,
        };
    }

    /**
     * "*" and "?" of the value are matched literally; "%", the wildcard of MySQL's LIKE that
     * conditions written for the MySQL worker contain ("%,5,%"), stays a wildcard.
     */
    private function escape(string $value): string
    {
        return str_replace('%', '*', addcslashes($value, '\\*?'));
    }
}
