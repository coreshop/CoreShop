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
use CoreShop\Bundle\TestBundle\Service\ClassStorageInterface;
use CoreShop\Component\Index\Model\IndexColumnInterface;
use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Webmozart\Assert\Assert;

/**
 * What is stored for an index, read anew from the database (for suites that change indices
 * through the Studio UI). Indices are addressed by their name, with the quotes.
 */
final class IndexDataContext implements Context
{
    /**
     * Properties of a column whose value is a configuration (an array), written as JSON.
     */
    private const CONFIGURATIONS = ['getterConfig', 'interpreterConfig', 'configuration'];

    public function __construct(
        private RepositoryInterface $indexRepository,
        private ServiceRegistryInterface $workerRegistry,
        private ClassStorageInterface $classStorage,
    ) {
    }

    /**
     * The table has a column `name` and any of `objectKey`, `objectType`, `dataType`,
     * `columnType`, `getter`, `getterConfig`, `interpreter`, `interpreterConfig` and
     * `configuration`. The index must have exactly the listed columns, in this order. The
     * configurations are written as JSON (`{"brickField": "attributes"}`) and compared as data; an
     * empty cell stands for no value (null or an empty configuration). A `className` of an object
     * brick or field collection of the scenario is written as the fixture named it
     * (`{"className": "IndexBrick"}`).
     */
    #[Then('/^the stored index ("[^"]+") should have these columns:$/')]
    public function theStoredIndexShouldHaveTheseColumns(string $name, TableNode $table): void
    {
        $index = $this->getIndex($name);
        $columns = [];

        foreach ($index->getColumns() as $column) {
            Assert::isInstanceOf($column, IndexColumnInterface::class);
            $columns[(string) $column->getName()] = $column;
        }

        $expectedNames = array_map(static fn (array $row): string => (string) $row['name'], $table->getColumnsHash());

        Assert::same(array_keys($columns), $expectedNames, sprintf(
            'The index %s should have the columns "%s", it has "%s".',
            $name,
            implode(', ', $expectedNames),
            implode(', ', array_keys($columns)),
        ));

        $accessor = PropertyAccess::createPropertyAccessor();
        $mismatches = [];

        foreach ($table->getColumnsHash() as $row) {
            $column = $columns[(string) $row['name']];

            foreach ($row as $property => $expected) {
                if ('name' === $property) {
                    continue;
                }

                $actual = $accessor->getValue($column, (string) $property);

                if (!$this->matches((string) $property, (string) $expected, $actual)) {
                    $mismatches[] = sprintf(
                        '%s.%s should be "%s", but is "%s"',
                        $row['name'],
                        $property,
                        $expected,
                        is_array($actual) ? json_encode($actual, \JSON_UNESCAPED_SLASHES) : var_export($actual, true),
                    );
                }
            }
        }

        Assert::isEmpty($mismatches, sprintf('The columns of the index %s differ: %s.', $name, implode('; ', $mismatches)));
    }

    #[Then('/^the stored index ("[^"]+") should have no columns$/')]
    public function theStoredIndexShouldHaveNoColumns(string $name): void
    {
        Assert::count($this->getIndex($name)->getColumns(), 0, sprintf('The index %s has columns.', $name));
    }

    /**
     * Asks the worker of the index for its structures: the MySQL worker has created the tables
     * of the index, OpenSearch the index.
     */
    #[Then('/^the worker of the stored index ("[^"]+") should have created its structures$/')]
    public function theWorkerShouldHaveCreatedItsStructures(string $name): void
    {
        $index = $this->getIndex($name);
        $worker = $this->workerRegistry->get((string) $index->getWorker());

        Assert::isInstanceOf($worker, WorkerInterface::class);

        // Creating the structures again is idempotent and fails when the configuration of the
        // index cannot be represented by the worker (e.g. an unknown column type).
        $worker->createOrUpdateIndexStructures($index);
    }

    private function getIndex(string $name): IndexInterface
    {
        $name = trim($name, '"');
        $index = $this->indexRepository->findOneBy(['name' => $name]);

        Assert::isInstanceOf($index, IndexInterface::class, sprintf('There is no stored index "%s".', $name));

        return $index;
    }

    private function matches(string $property, string $expected, mixed $actual): bool
    {
        if (in_array($property, self::CONFIGURATIONS, true)) {
            $expectedValue = '' === trim($expected) ? [] : json_decode($expected, true, 512, \JSON_THROW_ON_ERROR);

            if (is_array($expectedValue) && is_string($expectedValue['className'] ?? null) && $this->classStorage->has($expectedValue['className'])) {
                $expectedValue['className'] = $this->classStorage->get($expectedValue['className']);
            }

            return $this->canonical($expectedValue) === $this->canonical($actual ?? []);
        }

        if ('' === $expected) {
            return null === $actual || '' === $actual;
        }

        if (is_bool($actual)) {
            return $expected === ($actual ? 'true' : 'false');
        }

        return $expected === (string) $actual;
    }

    /**
     * Configurations compare as data: keys of objects in any order, scalars by their string
     * value (forms submit numbers as strings).
     */
    private function canonical(mixed $value): mixed
    {
        if (is_array($value)) {
            if (!array_is_list($value)) {
                ksort($value);
            }

            return array_map(fn (mixed $item): mixed => $this->canonical($item), $value);
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return null === $value ? null : (string) $value;
    }
}
