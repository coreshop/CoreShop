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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Context\NumberValueTrait;
use CoreShop\Bundle\TestBundle\Context\ObjectIdPlaceholderTrait;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\CategoryInterface as CoreCategoryInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Index\Condition\InArrayCondition;
use CoreShop\Component\Index\Factory\FilteredListingFactoryInterface;
use CoreShop\Component\Index\Filter\FilterProcessorInterface;
use CoreShop\Component\Index\Listing\ListingInterface;
use CoreShop\Component\Index\Listing\OrderAwareListingInterface;
use CoreShop\Component\Index\Listing\RawResultListingInterface;
use CoreShop\Component\Index\Model\FilterConditionInterface;
use CoreShop\Component\Index\Model\FilterInterface;
use CoreShop\Component\Index\Model\IndexableInterface;
use CoreShop\Component\Index\Order\SimpleOrder;
use CoreShop\Component\Resource\Model\ResourceInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use CoreShop\Component\Store\Model\StoreInterface;
use Pimcore\Model\DataObject\Concrete;
use Symfony\Component\HttpFoundation\ParameterBag;
use Webmozart\Assert\Assert;

final class FilterContext implements Context
{
    use NumberValueTrait;
    use ObjectIdPlaceholderTrait;

    public function __construct(
        private RepositoryInterface $filterRepository,
        private FilteredListingFactoryInterface $filterListFactory,
        private FilterProcessorInterface $filterProcessor,
        private SharedStorageInterface $sharedStorage,
    ) {
    }

    /**
     * What the index returns for the filter of a category page, queried like the storefront does
     * (`CategoryController`: products of the current store below the category, the conditions of
     * the filter with the query parameters of the page). Names in any order; `{category:Boots}`
     * in the query is the id of that category.
     */
    #[Then('/^the index should return the products ("[^"]*") for the filter of (category "[^"]+")(?: with ("[^"]*"))?$/')]
    public function theIndexShouldReturnTheProducts(string $products, CoreCategoryInterface $category, ?string $query = null): void
    {
        $list = $this->categoryListing($category, $query);
        $list->setLimit(1000);

        $actual = [];

        foreach ($list->load() as $object) {
            $actual[] = $object instanceof ProductInterface ? (string) $object->getName('en') : (string) $object->getId();
        }

        $expected = '' === trim($products, '" ') ? [] : array_map('trim', explode(',', trim($products, '"')));
        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The index returns the products "%s" for the filter of the category, expected "%s".', implode(', ', $actual), implode(', ', $expected)));
    }

    /**
     * The values the index offers for a condition (field name, or the name of a search) with their
     * number of products, `"SKU-1 (1), SKU-2 (1)"` in any order; category and relational values
     * are shown by the name of the object.
     */
    #[Then('/^the index should offer ("[^"]*") for the condition ("[^"]+") of the filter of (category "[^"]+")(?: with ("[^"]*"))?$/')]
    public function theIndexShouldOffer(string $values, string $field, CoreCategoryInterface $category, ?string $query = null): void
    {
        $filter = $category->getFilter();
        Assert::isInstanceOf($filter, FilterInterface::class, 'The category has no filter.');

        $parameters = $this->queryParameters($query);
        $list = $this->categoryListing($category, $query, false);
        $currentFilter = $this->filterProcessor->processConditions($filter, $list, new ParameterBag($parameters));
        $prepared = $this->findPreparedCondition($this->filterProcessor->prepareConditionsForRendering($filter, $list, $currentFilter), trim($field, '"'));

        Assert::notNull($prepared, sprintf('The filter of the category has no condition %s.', $field));

        $actual = [];

        foreach ($prepared['values'] ?? [] as $value) {
            $label = (string) $value['value'];

            if (isset($prepared['objects']) && is_numeric($label)) {
                $object = Concrete::getById((int) $label);
                $label = $object instanceof Concrete && method_exists($object, 'getName') ? (string) $object->getName() : $label;
            }

            $actual[] = trim(sprintf('%s (%d)', $label, (int) $value['count']));
        }

        // numbers by value (NumberValueTrait): MySQL returns "10.00", OpenSearch 10
        $expected = '' === trim($values, '" ') ? [] : array_map('trim', explode(',', trim($values, '"')));
        $expected = array_map(self::normalizeNumbers(...), $expected);
        $actual = array_map(self::normalizeNumbers(...), $actual);
        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The index offers "%s" for the condition, expected "%s".', implode(', ', $actual), implode(', ', $expected)));
    }

    #[Then('/^there should be a filter with name "([^"]+)"$/')]
    public function thereShouldBeAFilter($name): void
    {
        $filters = $this->filterRepository->findBy(['name' => $name]);

        Assert::eq(
            count($filters),
            1,
            sprintf('%d Filters have been found with name "%s".', count($filters), $name),
        );
    }

    #[Then('/^the (filter) should have (\d+) conditions$/')]
    public function theFilterShouldHaveXConditions(FilterInterface $filter, $count): void
    {
        Assert::eq(
            count($filter->getConditions()),
            $count,
            sprintf('%d Filters have been found with name "%s".', count($filter->getConditions()), $filter->getName()),
        );
    }

    #[Then('/the (filter) should have the values for (select) condition "([^"]+)":/')]
    #[Then('/the (filter) should have the values for (multiselect) condition "([^"]+)":/')]
    public function theFilterShouldHaveFollowingValuesForSelect(
        FilterInterface $filter,
        $conditionType,
        $field,
        TableNode $values,
    ): void {
        $conditions = $this->prepareFilter($filter);
        $shouldHaveConditions = [];

        foreach ($values as $value) {
            $shouldHaveConditions[] = $value['value'];
        }

        $filtered = array_filter(
            $filter->getConditions()->toArray(),
            static function (FilterConditionInterface $condition) use ($field) {
                return $condition->getConfiguration()['field'] === $field;
            },
        );

        $field = reset($filtered);

        Assert::isInstanceOf($field, FilterConditionInterface::class);
        Assert::eq($field->getType(), $conditionType);

        Assert::eq(count($conditions[$field->getId()]['values']), count($shouldHaveConditions));

        $values = array_map(
            function ($value) {
                return $value['value'];
            },
            $conditions[$field->getId()]['values'],
        );

        $diff = array_diff($shouldHaveConditions, $values);

        Assert::count($diff, 0);
    }

    #[Then('/the (filter) should have (\d+) values with count (\d+) for (relational_select) condition "([^"]+)"/')]
    #[Then('/the (filter) should have (\d+) values with count (\d+) for (relational_multiselect) condition "([^"]+)"/')]
    public function theFilterShouldHaveXValuesWithCountXForTypeAndField(
        FilterInterface $filter,
        $countOfValues,
        $countPerValue,
        $conditionType,
        $field,
    ): void {
        $conditions = $this->prepareFilter($filter);

        $filtered = array_filter(
            $filter->getConditions()->toArray(),
            static function (FilterConditionInterface $condition) use ($field) {
                return $condition->getConfiguration()['field'] === $field;
            },
        );

        $field = reset($filtered);

        Assert::isInstanceOf($field, FilterConditionInterface::class);
        Assert::eq($field->getType(), $conditionType);

        Assert::eq(count($conditions[$field->getId()]['values']), $countOfValues);

        $values = array_map(
            function ($value) {
                return $value['count'];
            },
            $conditions[$field->getId()]['values'],
        );

        Assert::eq($values[0], $countPerValue);
    }

    #[Then('/the (filter) should have (\d+) item(?:|s)$/')]
    public function theFilterShouldHaveXItemsForCategoryCondition(FilterInterface $filter, $countOfValues): void
    {
        $listing = $this->getFilterListing($filter);

        Assert::eq($listing->count(), $countOfValues);
    }

    #[Then('/the (filter) should have (\d+) item(?:|s) with params:$/')]
    public function theFilterShouldHaveXItemsForCategoryConditionWithParams(FilterInterface $filter, $countOfValues, TableNode $node): void
    {
        $params = [];

        foreach ($node as $row) {
            $params[$row['key']] = $row['value'];
        }

        $listing = $this->getFilterListing($filter, $params);

        Assert::eq($listing->count(), $countOfValues);
    }

    #[Then('/the (filter) should have (\d+) item(?:|s) for (manufacturer "[^"]+") in field "([^"]+)"$/')]
    #[Then('/the (filter) should have (\d+) item(?:|s) for value "([^"]+)" in field "([^"]+)"$/')]
    public function theFilterShouldHaveXItemsForCategoryWithObjectCondition(FilterInterface $filter, $countOfValues, $value, string $field): void
    {
        if ($value instanceof ResourceInterface) {
            $value = $value->getId();
        }

        if (str_contains($field, '[]')) {
            $field = str_replace('[]', '', $field);

            if (is_string($value) && str_contains($value, ',')) {
                $value = explode(',', $value);
            } else {
                $value = [$value];
            }
        }

        $params = [
            $field => $value,
        ];

        $listing = $this->getFilterListing($filter, $params);

        Assert::eq($listing->count(), $countOfValues);
    }

    #[Then('/^if I query the (filter) with a simple order for field "([^"]+)" and direction "([^"]+)" I should get two products "([^"]+)" and "([^"]+)"$/')]
    public function ifIQueryWithASimpleOrder(FilterInterface $filter, $orderKey, $orderDir, $firstResult, $secondResult): void
    {
        $filteredList = $this->filterListFactory->createList($filter, new ParameterBag());
        $filteredList->setLocale('en');

        if ($filteredList instanceof OrderAwareListingInterface) {
            // instead of the order of the filter (the step passed only while that was "o_id" and the
            // products were created in the expected order)
            $filteredList->resetOrder();
            $filteredList->addOrder(new SimpleOrder($orderKey, $orderDir));
        }

        $filteredList->load();
        $result = [];

        foreach ($filteredList->getObjects() as $object) {
            if (!$object instanceof IndexableInterface) {
                continue;
            }

            $result[] = $object->getIndexableName($filter->getIndex(), 'en');
        }

        Assert::eq([$firstResult, $secondResult], $result);
    }

    #[Then('/^the raw result for the (filter) should look like:$/')]
    public function theRawResultForTheFilterShouldLookLike(FilterInterface $filter, TableNode $table): void
    {
        $parameterBag = new ParameterBag();

        $filteredList = $this->filterListFactory->createList($filter, $parameterBag);
        $filteredList->setLocale('en');
        $filteredList->setVariantMode(ListingInterface::VARIANT_MODE_HIDE);

        if (!$filteredList instanceof RawResultListingInterface) {
            throw new \RuntimeException('FilteredList is not an instance of RawResultListingInterface');
        }

        $tableRaw = array_values($table->getTable());
        $header = null;
        $data = [];

        foreach ($tableRaw as $index => $value) {
            if ($index === 0) {
                $header = $value;

                continue;
            }

            $data[] = array_combine($header, $value);
        }

        $rawResult = $filteredList->loadRawResult();

        foreach ($data as $rowIndex => $entry) {
            foreach ($entry as $key => $value) {
                Assert::keyExists($rawResult[$rowIndex], $key);
                Assert::eq($rawResult[$rowIndex][$key], $value);
            }
        }
    }

    private function categoryListing(CoreCategoryInterface $category, ?string $query, bool $processConditions = true): ListingInterface
    {
        $filter = $category->getFilter();
        Assert::isInstanceOf($filter, FilterInterface::class, 'The category has no filter.');

        $store = $this->sharedStorage->get('store');
        Assert::isInstanceOf($store, StoreInterface::class);

        $list = $this->filterListFactory->createList($filter, new ParameterBag());
        $list->setLocale('en');
        $list->setVariantMode(ListingInterface::VARIANT_MODE_HIDE);
        $list->addCondition(new InArrayCondition('stores', [$store->getId()]), 'PRECONDITION_stores');
        $list->addCondition(new InArrayCondition('parentCategoryIds', [$category->getId()]), 'PRECONDITION_parentCategoryIds');

        if ($processConditions) {
            $this->filterProcessor->processConditions($filter, $list, new ParameterBag($this->queryParameters($query)));
        }

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    private function queryParameters(?string $query): array
    {
        $parameters = [];
        parse_str($this->replaceObjectIdPlaceholders(trim((string) $query, '"')), $parameters);

        return $parameters;
    }

    /**
     * @param array<array-key, array<string, mixed>> $prepared
     *
     * @return array<string, mixed>|null
     */
    private function findPreparedCondition(array $prepared, string $field): ?array
    {
        foreach ($prepared as $condition) {
            if (($condition['fieldName'] ?? $condition['label'] ?? null) === $field) {
                return $condition;
            }

            if (isset($condition['conditions']) && null !== ($inner = $this->findPreparedCondition($condition['conditions'], $field))) {
                return $inner;
            }
        }

        return null;
    }

    private function prepareFilter(FilterInterface $filter, array $filterParams = []): array
    {
        $parameterBag = new ParameterBag($filterParams);

        $filteredList = $this->filterListFactory->createList($filter, $parameterBag);
        $filteredList->setLocale('en');
        $filteredList->setVariantMode(ListingInterface::VARIANT_MODE_HIDE);

        $currentFilter = $this->filterProcessor->processConditions($filter, $filteredList, $parameterBag);

        return $this->filterProcessor->prepareConditionsForRendering($filter, $filteredList, $currentFilter);
    }

    private function getFilterListing(FilterInterface $filter, array $filterParams = []): ListingInterface
    {
        $parameterBag = new ParameterBag($filterParams);

        $filteredList = $this->filterListFactory->createList($filter, $parameterBag);
        $filteredList->setLocale('en');
        $filteredList->setVariantMode(ListingInterface::VARIANT_MODE_HIDE);

        $this->filterProcessor->processConditions($filter, $filteredList, $parameterBag);

        return $filteredList;
    }
}
