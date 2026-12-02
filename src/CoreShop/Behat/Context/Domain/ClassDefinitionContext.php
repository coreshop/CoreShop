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
use Pimcore\Model\DataObject\ClassDefinition;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Webmozart\Assert\Assert;

/**
 * What is stored in a class definition: its fields, their types and settings.
 */
final class ClassDefinitionContext implements Context
{
    /**
     * Two columns, field name and field type.
     */
    #[Then('/^the (behat-class "[^"]+") should have the fields:$/')]
    public function theClassShouldHaveTheFields(ClassDefinition $class, TableNode $table): void
    {
        $missing = [];

        foreach ($table->getRows() as [$name, $type]) {
            $field = $class->getFieldDefinition($name);
            $actual = $field?->getFieldtype();

            if ($type !== $actual) {
                $missing[] = sprintf('%s (%s): %s', $name, $type, $actual ?? 'missing');
            }
        }

        Assert::isEmpty($missing, sprintf('The class "%s" has not got the fields: %s.', (string) $class->getName(), implode(', ', $missing)));
    }

    #[Then('/^the (behat-class "[^"]+") should have the field ("[^"]+") of the type ("[^"]+")$/')]
    public function theClassShouldHaveTheFieldOfTheType(ClassDefinition $class, string $name, string $type): void
    {
        $name = trim($name, '"');
        $field = $class->getFieldDefinition($name);

        Assert::notNull($field, sprintf('The class "%s" has no field "%s".', (string) $class->getName(), $name));
        Assert::same($field->getFieldtype(), trim($type, '"'));
    }

    #[Then('/^the (behat-class "[^"]+") should not have the field ("[^"]+")$/')]
    public function theClassShouldNotHaveTheField(ClassDefinition $class, string $name): void
    {
        $name = trim($name, '"');

        Assert::null($class->getFieldDefinition($name), sprintf('The class "%s" has a field "%s".', (string) $class->getName(), $name));
    }

    /**
     * Table of setting (property of the field definition) and value; booleans are written as
     * `true`/`false`, null as an empty value.
     */
    #[Then('/^the field ("[^"]+") of the (behat-class "[^"]+") should have the settings:$/')]
    public function theFieldOfTheClassShouldHaveTheSettings(string $name, ClassDefinition $class, TableNode $table): void
    {
        $name = trim($name, '"');
        $field = $class->getFieldDefinition($name);

        Assert::notNull($field, sprintf('The class "%s" has no field "%s".', (string) $class->getName(), $name));

        $accessor = PropertyAccess::createPropertyAccessor();

        foreach ($table->getRowsHash() as $setting => $expected) {
            $value = $accessor->getValue($field, (string) $setting);

            $actual = match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                null === $value => '',
                is_scalar($value) => (string) $value,
                default => json_encode($value, \JSON_THROW_ON_ERROR),
            };

            Assert::same($actual, (string) $expected, sprintf('The setting "%s" of the field "%s" should be "%s", it is "%s".', $setting, $name, $expected, $actual));
        }
    }
}
