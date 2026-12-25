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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use CoreShop\Bundle\ResourceBundle\Form\Registry\FormTypeRegistryInterface;
use CoreShop\Bundle\TestBundle\Context\ObjectIdPlaceholderTrait;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\CategoryInterface  as CoreCategoryInterface;
use CoreShop\Component\Index\Model\FilterConditionInterface;
use CoreShop\Component\Index\Model\FilterInterface;
use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Product\Model\CategoryInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Form\FormFactoryInterface;

final class FilterContext implements Context
{
    use ObjectIdPlaceholderTrait;

    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private ObjectManager $objectManager,
        private FactoryInterface $filterFactory,
        private FactoryInterface $filterConditionFactory,
        private FormTypeRegistryInterface $userConditionFormTypes,
        private FormTypeRegistryInterface $preConditionFormTypes,
        private FormFactoryInterface $formFactory,
    ) {
    }

    #[Given('/^the site has a filter "([^"]+)" for (index "[^"]+")$/')]
    public function theSiteHasAFilterForIndex($name, IndexInterface $index): void
    {
        $this->createFilter($name, $index);
    }

    #[Given('/the (filter) has following conditions:/')]
    public function theFilterHasFollowingConditions(FilterInterface $filter, TableNode $table): void
    {
        $hash = $table->getHash();

        foreach ($hash as $row) {
            /**
             * @var FilterConditionInterface $condition
             */
            $condition = $this->filterConditionFactory->createNew();
            $condition->setType($row['type']);
            $condition->setConfiguration([
                'field' => $row['field'],
            ]);
            $condition->setLabel($row['label']);

            $filter->addCondition($condition);

            $this->objectManager->persist($condition);
        }

        $this->saveFilter($filter);
    }

    #[Given('/the (filter) has a category condition without category$/')]
    #[Given('/the (filter) has a category condition with (category "[^"]+")$/')]
    #[Given('/the (filter) has a category condition with (category "[^"]+") and it (includes all subcategories)$/')]
    public function theFilterHasACategoryConditionWithCategory(FilterInterface $filter, ?CategoryInterface $category = null, $includeAllChilds = ''): void
    {
        $condition = $this->filterConditionFactory->createNew();
        $condition->setType('category_select');
        $condition->setConfiguration([
            'preSelect' => $category ? $category->getId() : null,
            'includeSubCategories' => $includeAllChilds === 'includes all subcategories',
        ]);
        $condition->setLabel('Category');

        $filter->addCondition($condition);

        $this->objectManager->persist($condition);

        $this->saveFilter($filter);
    }

    #[Given('/the (filter) has a condition with label "([^"]+)" and type "([^"]+)"$/')]
    #[Given('/the (filter) has a condition with label "([^"]+)" and type "([^"]+)" and a preselect for "([^"]+)"$/')]
    #[Given('/the (filter) has a condition with label "([^"]+)" and type "([^"]+)" on field "([^"]+)"$/')]
    public function theFilterHasNameSelect(FilterInterface $filter, string $label, string $type, ?string $preselect = null, ?string $field = null)
    {
        /**
         * @var FilterInterface $filter
         */
        $condition = $this->filterConditionFactory->createNew();
        $condition->setType($type);
        $condition->setLabel($label);

        $filter->setOrderDirection('asc');
        $filter->setOrderKey('o_id');

        $condition->setConfiguration([
            'field' => 'internalName',
            'preSelect' => $preselect,
            'type' => 'string',
            'fields' => ['internalName'],
            'name' => 'dummy',
            'searchTerm' => '',
            'pattern' => 'both',
            'concatenator' => 'OR',
        ]);

        $filter->addCondition($condition);

        $this->objectManager->persist($condition);

        $this->saveFilter($filter);
    }

    /**
     * Conditions of any type, as the filter editor stores them. Columns: `kind` (`user` or `pre`
     * for a pre-condition), `type`, `label` and `configuration` (JSON, like the configuration of
     * the condition type's form: `{"field": "sku", "preSelect": "SKU-1"}`). In the configuration,
     * `{category:Boots}` / `{manufacturer:Nike}` are replaced by the id of that object, and the
     * `conditions` of a `nested` condition are a list of conditions with `type`, `label` and
     * `configuration`.
     */
    #[Given('/^the (filter) has these conditions:$/')]
    public function theFilterHasTheseConditions(FilterInterface $filter, TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $kind = $row['kind'] ?? 'user';
            $configuration = json_decode($this->replaceObjectIdPlaceholders((string) ($row['configuration'] ?? '')) ?: '{}', true, 512, \JSON_THROW_ON_ERROR);
            $condition = $this->createCondition((string) $row['type'], (string) ($row['label'] ?? ''), $configuration, 'pre' === $kind);

            match ($kind) {
                'user' => $filter->addCondition($condition),
                'pre' => $filter->addPreCondition($condition),
                default => throw new \InvalidArgumentException(sprintf('Unknown kind "%s" of a filter condition (user, pre).', $row['kind'])),
            };

            $this->objectManager->persist($condition);
        }

        $this->saveFilter($filter);
    }

    /**
     * The direction is stored as given, "ASC" is the default of filters created by earlier versions.
     */
    #[Given('/^the (filter) is sorted by "([^"]+)" "(asc|desc|ASC|DESC)"$/')]
    public function theFilterIsSortedBy(FilterInterface $filter, string $orderKey, string $orderDirection): void
    {
        $filter->setOrderKey($orderKey);
        $filter->setOrderDirection($orderDirection);

        $this->saveFilter($filter);
    }

    #[Given('/the (filter) gets added to (category "[^"]+")$/')]
    public function theFilterAddedToCategory(FilterInterface $filter, ?CoreCategoryInterface $category = null): void
    {
        /**
         * @var CoreCategoryInterface $category
         */
        $category->setFilter($filter);
        $category->save();
    }

    /**
     * @param string $name
     */
    private function createFilter($name, IndexInterface $index): void
    {
        /**
         * @var FilterInterface $filter
         * @var IndexInterface $index
         */
        $filter = $this->filterFactory->createNew();
        $filter->setName($name);
        $filter->setIndex($index);
        $this->saveFilter($filter);
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function createCondition(string $type, string $label, array $configuration, bool $isPreCondition = false): FilterConditionInterface
    {
        // Every field of the condition type's form is part of the stored configuration (null when
        // empty), like after saving the filter in the editor.
        $formTypes = $isPreCondition ? $this->preConditionFormTypes : $this->userConditionFormTypes;

        if ($formTypes->has($type, 'default')) {
            foreach ($this->formFactory->create($formTypes->get($type, 'default'))->all() as $name => $field) {
                $configuration[$name] ??= null;
            }
        }

        // The editor stores the inner conditions of a nested condition as condition objects in the
        // configuration (JSON column): they come back as arrays when the filter is loaded.
        if (isset($configuration['conditions']) && is_array($configuration['conditions'])) {
            $configuration['conditions'] = array_map(
                fn (array $inner): FilterConditionInterface => $this->createCondition(
                    (string) $inner['type'],
                    (string) ($inner['label'] ?? ''),
                    (array) ($inner['configuration'] ?? []),
                    $isPreCondition,
                ),
                $configuration['conditions'],
            );
        }

        /** @var FilterConditionInterface $condition */
        $condition = $this->filterConditionFactory->createNew();
        $condition->setType($type);
        $condition->setLabel($label);
        $condition->setConfiguration($configuration);

        return $condition;
    }

    private function saveFilter(FilterInterface $filter): void
    {
        /**
         * @var FilterInterface $filter
         */
        $this->objectManager->persist($filter);
        $this->objectManager->flush();

        $this->sharedStorage->set('filter', $filter);
    }
}
