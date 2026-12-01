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
use Doctrine\Persistence\ObjectRepository;
use Pimcore\Bundle\GenericDataIndexBundle\Service\SearchIndex\ClassDefinition\ClassDefinitionReindexServiceInterface;
use Pimcore\Model\DataObject\ClassDefinition;
use Pimcore\Model\DataObject\ClassDefinition\Data;
use Pimcore\Model\DataObject\ClassDefinition\Layout;
use Pimcore\Model\DataObject\Concrete;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Webmozart\Assert\Assert;

/**
 * Fields of the CoreShop field types on the throwaway classes of a scenario
 * (`there is a pimcore class "Fields"`), and values for them. Most CoreShop field types are not
 * used by an installed class in an editable way, a class of the scenario gives every one of
 * them a field.
 */
final class ObjectFieldContext implements Context
{
    /**
     * Properties a resource can be found by, the first one it has a value for is compared.
     */
    private const IDENTIFYING_PROPERTIES = ['name', 'identifier', 'isoCode'];

    /**
     * @param array<string, ObjectRepository<object>> $repositories field type => repository of the resource the field selects
     */
    public function __construct(
        private array $repositories,
        private ClassDefinitionReindexServiceInterface $classDefinitionReindexService,
    ) {
    }

    /**
     * Adds the fields in one go, the class is saved (and its tables are rebuilt) once:
     *
     *   | carrier  | coreShopCarrier            |                              |
     *   | carriers | coreShopCarrierMultiselect |                              |
     *   | product  | coreShopRelation           | {"stack": "coreshop.product"} |
     *
     * The third column takes settings of the field as JSON.
     */
    #[Given('/^the (definition) has the CoreShop fields:$/')]
    public function theDefinitionHasTheCoreShopFields(ClassDefinition $definition, TableNode $table): void
    {
        $layout = $definition->getLayoutDefinitions();

        Assert::isInstanceOf($layout, Layout::class);

        $panel = $layout->getChildren()[0] ?? null;

        Assert::isInstanceOf($panel, Layout::class, 'The class has no panel to put the fields on.');

        foreach ($table->getRows() as $row) {
            $settings = '' !== trim($row[2] ?? '') ? json_decode($row[2], true, 512, \JSON_THROW_ON_ERROR) : [];

            $field = ClassDefinition\Service::generateLayoutTreeFromArray([
                'fieldtype' => $row[1],
                'datatype' => 'data',
                'name' => $row[0],
                'title' => $row[0],
            ] + $settings, true);

            Assert::isInstanceOf($field, Data::class, sprintf('"%s" is not a field type.', $row[1]));

            $panel->addChild($field);
        }

        $definition->setLayoutDefinitions($layout);
        $definition->save();

        // Pimcore Studio reads objects from the Generic Data Index. The index of a new class is
        // created by a messenger worker, and there is none while the scenarios run.
        $this->classDefinitionReindexService->reindexClassDefinition($definition, true, false);
    }

    /**
     * Sets a field that selects a CoreShop resource by the name of the resource, several
     * resources separated by ", " for the multiselect types.
     */
    #[Given('/^the (object-instance) has ("[^"]*") in the CoreShop field ("[^"]+")$/')]
    public function theObjectInstanceHasInTheCoreShopField(Concrete $object, string $names, string $field): void
    {
        // Captured with their quotes: a bare "carrier" or "country" would be turned into the
        // fixture of that name by the transform contexts.
        $names = trim($names, '"');
        $field = trim($field, '"');

        $definition = $object->getClass()->getFieldDefinition($field);

        Assert::notNull($definition, sprintf('The class "%s" has no field "%s".', $object->getClassName(), $field));

        $type = $definition->getFieldType();

        Assert::keyExists($this->repositories, $type, sprintf('No repository is known for fields of the type "%s".', $type));

        $resources = array_map(
            fn (string $name): object => $this->find($type, trim($name)),
            '' === $names ? [] : explode(',', $names),
        );

        if (str_ends_with($type, 'Multiselect')) {
            $object->setValue($field, array_map(static fn (object $resource): string => (string) $resource->getId(), $resources));
        } else {
            $object->setValue($field, $resources[0] ?? null);
        }

        $object->save();
    }

    private function find(string $type, string $name): object
    {
        $accessor = PropertyAccess::createPropertyAccessor();

        foreach ($this->repositories[$type]->findAll() as $resource) {
            foreach (self::IDENTIFYING_PROPERTIES as $property) {
                if (!$accessor->isReadable($resource, $property)) {
                    continue;
                }

                $value = $accessor->getValue($resource, $property);

                if (is_scalar($value) && '' !== (string) $value) {
                    if ($name === (string) $value) {
                        return $resource;
                    }

                    break;
                }
            }
        }

        throw new \InvalidArgumentException(sprintf('There is no "%s" to put into a field of the type "%s".', $name, $type));
    }
}
