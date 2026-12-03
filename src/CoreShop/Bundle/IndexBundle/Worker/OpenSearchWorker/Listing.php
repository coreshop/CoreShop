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

namespace CoreShop\Bundle\IndexBundle\Worker\OpenSearchWorker;

use CoreShop\Bundle\IndexBundle\Worker\AbstractListing;
use CoreShop\Bundle\IndexBundle\Worker\OpenSearchWorker;
use CoreShop\Component\Index\Condition\ConditionInterface;
use CoreShop\Component\Index\Listing\ListingInterface;
use CoreShop\Component\Index\Worker\OpenSearchWorkerInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use Pimcore\Model\DataObject\Concrete;

class Listing extends AbstractListing
{
    /**
     * OpenSearch's default index.max_result_window: a listing without a limit loads all products.
     */
    public const int MAX_RESULT_WINDOW = 10000;

    /**
     * The values of a condition are loaded completely (a terms aggregation returns 10 by default).
     */
    public const int MAX_GROUP_BY_VALUES = 10000;

    private const string PRECONDITION_PREFIX = 'PRECONDITION_';

    protected ?array $objects = null;

    protected string $order = 'asc';

    protected string|array $orderKey = '';

    protected ?int $limit = null;

    protected ?int $offset = null;

    protected string $variantMode = ListingInterface::VARIANT_MODE_HIDE;

    protected array $conditions = [];

    protected array $relationConditions = [];

    protected array $queryConditions = [];

    protected bool $enabled = true;

    protected WorkerInterface $worker;

    protected ?int $totalCount = null;

    /**
     * Values per field, excluded conditions and relation/value kind; reset with the conditions.
     *
     * @var array<string, array>
     */
    protected array $preparedGroupByValuesResults = [];

    public function getObjects(): ?array
    {
        if ($this->objects === null) {
            $this->load();
        }

        return $this->objects;
    }

    public function addCondition(ConditionInterface $condition, $fieldName): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        $this->conditions[$fieldName][] = $condition;
    }

    public function addQueryCondition(ConditionInterface $condition, $fieldName): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        $this->queryConditions[$fieldName][] = $condition;
    }

    public function addRelationCondition(ConditionInterface $condition, $fieldName): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        $this->relationConditions[$fieldName][] = $condition;
    }

    public function resetCondition($fieldName): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        unset($this->conditions[$fieldName]);
    }

    public function resetQueryCondition($fieldName): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        unset($this->queryConditions[$fieldName]);
    }

    public function resetConditions(): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        $this->conditions = [];
        $this->relationConditions = [];
        $this->queryConditions = [];
    }

    public function setOrder($order): void
    {
        $this->objects = null;
        $this->order = $order;
    }

    public function getOrder(): string
    {
        return $this->order;
    }

    public function setOrderKey($orderKey): void
    {
        $this->objects = null;
        $this->orderKey = $orderKey;
    }

    public function getOrderKey(): array|string
    {
        return $this->orderKey;
    }

    public function setLimit($limit): void
    {
        if ($this->limit !== $limit) {
            $this->objects = null;
        }

        $this->limit = $limit;
    }

    public function getLimit(): ?int
    {
        return $this->limit;
    }

    public function setOffset($offset): void
    {
        if ($this->offset !== $offset) {
            $this->objects = null;
        }

        $this->offset = $offset;
    }

    public function getOffset(): ?int
    {
        return $this->offset;
    }

    public function setVariantMode($variantMode): void
    {
        $this->objects = null;
        $this->totalCount = null;
        $this->preparedGroupByValuesResults = [];
        $this->variantMode = $variantMode;
    }

    public function getVariantMode(): string
    {
        return $this->variantMode;
    }

    public function setEnabled($enabled): void
    {
        $this->enabled = $enabled;
    }

    public function getEnabled(): bool
    {
        return $this->enabled;
    }

    public function load(array $options = []): ?array
    {
        $params = $this->getSearchParams();
        $params['body']['track_total_hits'] = true;
        $params['body']['size'] = $this->limit ?? self::MAX_RESULT_WINDOW;

        if (null !== $this->getOffset()) {
            $params['body']['from'] = $this->getOffset();
        }

        $sort = $this->getSort();

        if ([] !== $sort) {
            $params['body']['sort'] = $sort;
        }

        $result = $this->getWorker()->getClient($this->index)
            ->search($params)
        ;

        $total = $result['hits']['total'] ?? 0;
        $this->totalCount = (int) (\is_array($total) ? ($total['value'] ?? 0) : $total);
        $this->objects = [];

        foreach ($result['hits']['hits'] as $hit) {
            $object = Concrete::getById($hit['_source']['o_id']);

            if ($object instanceof Concrete) {
                $this->objects[] = $object;
            }
        }

        return $this->objects;
    }

    /**
     * The values of a column with the number of products, like the MySQL worker: the conditions of
     * the listing apply, except those added for the field itself (key = field name), so a condition
     * keeps offering its other values while one of them is chosen. Products without a value are
     * counted as the value null (first, like MySQL's ORDER BY).
     */
    public function getGroupByValues($fieldName, $countValues = false, $fieldNameShouldBeExcluded = true): array
    {
        return $this->doGetGroupByValues($fieldName, $countValues, $fieldNameShouldBeExcluded);
    }

    /**
     * The related objects of a relation field (the nested "_relations" documents) with the number
     * of products relating to each.
     */
    public function getGroupByRelationValues($fieldName, $countValues = false, $fieldNameShouldBeExcluded = true): array
    {
        return $this->doGetGroupByValues($fieldName, $countValues, $fieldNameShouldBeExcluded, true);
    }

    public function getGroupBySystemValues($fieldName, $countValues = false, $fieldNameShouldBeExcluded = true): array
    {
        return $this->doGetGroupByValues($fieldName, $countValues, $fieldNameShouldBeExcluded);
    }

    public function buildSimilarityOrderBy(array $fields, int $objectId): string
    {
        throw new \BadMethodCallException('Not implemented');
    }

    public function current(): Concrete|false
    {
        /**
         * @var Concrete|false $object
         */
        $object = \current($this->getObjects());

        return $object;
    }

    public function next(): void
    {
        $this->getObjects();

        \next($this->objects);
    }

    public function key(): int|null
    {
        return \key($this->getObjects());
    }

    public function valid(): bool
    {
        return false !== $this->current();
    }

    public function rewind(): void
    {
        $this->getObjects();

        \reset($this->objects);
    }

    /**
     * All products matching the conditions, not only those of the loaded page (the paginator
     * takes the number of pages from it).
     */
    public function count(): int
    {
        if (null === $this->totalCount) {
            $params = $this->getSearchParams();
            $params['body']['size'] = 0;
            $params['body']['track_total_hits'] = true;

            $result = $this->getWorker()->getClient($this->index)
                ->search($params)
            ;

            $total = $result['hits']['total'] ?? 0;
            $this->totalCount = (int) (\is_array($total) ? ($total['value'] ?? 0) : $total);
        }

        return $this->totalCount;
    }

    public function getItems(int $offset, int $itemCountPerPage): array
    {
        $this->setOffset($offset);
        $this->setLimit($itemCountPerPage);

        return $this->getObjects();
    }

    public function getWorker(): OpenSearchWorker
    {
        /**
         * @var OpenSearchWorker $worker
         */
        $worker = $this->worker;

        return $worker;
    }

    protected function doGetGroupByValues(string $fieldName, bool $countValues = false, bool $fieldNameShouldBeExcluded = true, bool $relation = false): array
    {
        $excludedFieldName = $fieldNameShouldBeExcluded ? $fieldName : null;
        $cacheKey = implode('|', [$relation ? 'relation' : 'value', $fieldName, (string) $excludedFieldName]);

        if (!isset($this->preparedGroupByValuesResults[$cacheKey])) {
            $this->preparedGroupByValuesResults[$cacheKey] = $relation
                ? $this->loadGroupByRelationValues($fieldName, $excludedFieldName)
                : $this->loadGroupByValues($fieldName, $excludedFieldName);
        }

        $results = $this->preparedGroupByValuesResults[$cacheKey];

        if (true === $countValues) {
            return $results;
        }

        return array_values(array_filter(
            array_map(static fn (array $result): mixed => $result['value'], $results),
            static fn (mixed $value): bool => null !== $value && '' !== $value,
        ));
    }

    /**
     * @return list<array{value: mixed, count: int}>
     */
    private function loadGroupByValues(string $fieldName, ?string $excludedFieldName): array
    {
        $index = $this->getIndex();
        $fieldType = $this->getWorker()->getFieldType($index, $fieldName);

        // unknown fields and analyzed text cannot be aggregated
        if (null === $fieldType || OpenSearchWorkerInterface::FIELD_TYPE_TEXT === $fieldType) {
            return [];
        }

        $path = $this->getWorker()->getFieldPath($index, $fieldName, $this->getLocale());

        $params = $this->getSearchParams($excludedFieldName);
        $params['body']['size'] = 0;
        $params['body']['_source'] = false;
        $params['body']['aggs'] = [
            'values' => $this->withObjectCount([
                'terms' => [
                    'field' => $path,
                    'size' => self::MAX_GROUP_BY_VALUES,
                    'order' => ['_key' => 'asc'],
                ],
            ]),
            'missing' => $this->withObjectCount([
                'missing' => ['field' => $path],
            ]),
        ];

        $result = $this->getWorker()->getClient($this->index)
            ->search($params)
        ;

        $values = [];
        $missingCount = $this->getBucketCount($result['aggregations']['missing'] ?? []);

        if ($missingCount > 0) {
            $values[] = ['value' => null, 'count' => $missingCount];
        }

        foreach ($result['aggregations']['values']['buckets'] ?? [] as $bucket) {
            $values[] = [
                'value' => $bucket['key'],
                'count' => $this->getBucketCount($bucket),
            ];
        }

        return $values;
    }

    /**
     * @return list<array{value: mixed, count: int}>
     */
    private function loadGroupByRelationValues(string $fieldName, ?string $excludedFieldName): array
    {
        $params = $this->getSearchParams($excludedFieldName);
        $params['body']['size'] = 0;
        $params['body']['_source'] = false;
        $params['body']['aggs'] = [
            'relations' => [
                'nested' => ['path' => '_relations'],
                'aggs' => [
                    'field' => [
                        'filter' => ['term' => ['_relations.fieldname' => $fieldName]],
                        'aggs' => [
                            'values' => [
                                'terms' => [
                                    'field' => '_relations.dest',
                                    'size' => self::MAX_GROUP_BY_VALUES,
                                    'order' => ['_key' => 'asc'],
                                ],
                                'aggs' => [
                                    'products' => $this->withObjectCount([
                                        'reverse_nested' => (object) [],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $result = $this->getWorker()->getClient($this->index)
            ->search($params)
        ;

        $values = [];

        foreach ($result['aggregations']['relations']['field']['values']['buckets'] ?? [] as $bucket) {
            $values[] = [
                'value' => $bucket['key'],
                'count' => $this->getBucketCount($bucket['products'] ?? []),
            ];
        }

        return $values;
    }

    /**
     * In the variant mode "include parent object" a value counts the products (virtual objects),
     * not the variants that have it (MySQL: count(DISTINCT o_virtualObjectId)).
     */
    private function withObjectCount(array $aggregation): array
    {
        if ($this->getVariantMode() === ListingInterface::VARIANT_MODE_INCLUDE_PARENT_OBJECT) {
            $aggregation['aggs'] = [
                'objectCount' => [
                    'cardinality' => ['field' => 'o_virtualObjectId'],
                ],
            ];
        }

        return $aggregation;
    }

    private function getBucketCount(array $bucket): int
    {
        if (isset($bucket['objectCount']['value'])) {
            return (int) $bucket['objectCount']['value'];
        }

        return (int) ($bucket['doc_count'] ?? 0);
    }

    /**
     * The order key (a column or system attribute; localized ones in the language of the listing)
     * and the id as tie-breaker, so pages do not overlap. Analyzed text cannot be sorted.
     */
    private function getSort(): array
    {
        $sort = [];
        $direction = 'desc' === strtolower($this->getOrder()) ? 'desc' : 'asc';

        foreach ((array) $this->getOrderKey() as $orderKey) {
            if (!\is_string($orderKey) || '' === $orderKey) {
                continue;
            }

            $fieldType = $this->getWorker()->getFieldType($this->getIndex(), $orderKey);

            if (OpenSearchWorkerInterface::FIELD_TYPE_TEXT === $fieldType) {
                continue;
            }

            $sort[] = [
                $this->getWorker()->getFieldPath($this->getIndex(), $orderKey, $this->getLocale()) => [
                    'order' => $direction,
                    'unmapped_type' => OpenSearchWorkerInterface::FIELD_TYPE_KEYWORD,
                ],
            ];
        }

        if ([] !== $sort) {
            $sort[] = ['o_id' => ['order' => 'asc']];
        }

        return $sort;
    }

    private function renderConditionParams(bool $relation = false): array
    {
        $params = [
            'index' => $this->getIndex(),
            'locale' => $this->getLocale(),
        ];

        if ($relation) {
            $params['relation'] = true;
        }

        return $params;
    }

    private function getSearchParams(?string $excludedFieldName = null): array
    {
        $body = [
            'query' => [
                'bool' => [
                    'filter' => [],
                ],
            ],
        ];

        $renderConditions = [
            'must' => [
                ['term' => ['active' => true]],
            ],
        ];

        if ($this->getVariantMode() === self::VARIANT_MODE_HIDE) {
            $renderConditions['must_not'] = [
                ['term' => ['o_type' => 'variant']],
            ];
        } elseif ($this->getVariantMode() === self::VARIANT_MODE_VARIANTS_ONLY) {
            $renderConditions['must_not'] = [
                ['term' => ['o_type' => 'object']],
            ];
        }

        foreach ($this->conditions as $fieldName => $condArray) {
            if ($fieldName === $excludedFieldName || !\is_array($condArray)) {
                continue;
            }

            foreach ($condArray as $cond) {
                $renderedCondition = $this->worker->renderCondition($cond, $this->renderConditionParams());

                foreach ($renderedCondition as $key => $value) {
                    if (!in_array($key, ['must', 'must_not', 'should', 'filter'], true)) {
                        continue;
                    }

                    if (!isset($renderConditions[$key])) {
                        $renderConditions[$key] = [];
                    }

                    $renderConditions[$key][] = $value;
                }
            }
        }

        foreach ($this->relationConditions as $fieldName => $condArray) {
            if ($fieldName === $excludedFieldName || !\is_array($condArray)) {
                continue;
            }

            // The filter processors key pre-conditions "PRECONDITION_<field>" (FilterProcessor),
            // the relations of the documents are stored under the field name itself.
            $relationFieldName = str_starts_with((string) $fieldName, self::PRECONDITION_PREFIX)
                ? substr((string) $fieldName, \strlen(self::PRECONDITION_PREFIX))
                : (string) $fieldName;

            foreach ($condArray as $cond) {
                $nested = [
                    'nested' => [
                        'path' => '_relations',
                        'query' => [
                            'bool' => [
                                'must' => [
                                    ['term' => ['_relations.fieldname' => $relationFieldName]],
                                ],
                            ],
                        ],
                    ],
                ];

                $renderedCondition = $this->worker->renderCondition($cond, $this->renderConditionParams(true));

                foreach ($renderedCondition as $key => $value) {
                    if (!in_array($key, ['must', 'must_not', 'should', 'filter'], true)) {
                        continue;
                    }

                    $nested['nested']['query']['bool'][$key][] = $value;
                }

                $renderConditions['must'][] = $nested;
            }
        }

        $body['query']['bool'] = $renderConditions;

        return [
            'index' => $this->getWorker()->getIndexName($this->index->getName()),
            'body' => $body,
        ];
    }
}
