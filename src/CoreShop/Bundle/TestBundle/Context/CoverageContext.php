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

namespace CoreShop\Bundle\TestBundle\Context;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Context\Ui\Frontend\FeatureExamplesTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Registry\TypeRegistryInterface;
use Pimcore\Model\User\Permission\Definition;

/**
 * Completeness checks of data-driven features: a scenario outline has one example per type of a
 * registry of the code, and the check fails as soon as a type is registered that no example covers
 * (or an example names a type that is gone). The examples are read from the feature file itself,
 * `@wip` ones included ({@see FeatureExamplesTrait}).
 *
 * - types: {@see TypeRegistryInterface} (`core_shop_test.type_registries`), columns `kind` and `type`
 *   unless the registry says otherwise;
 * - Studio permissions: the permission definitions of a category (`users_permission_definitions`),
 *   column `permission`.
 */
final class CoverageContext implements Context
{
    use FeatureExamplesTrait;
    use StepArgumentTrait;

    private ?FeatureNode $feature = null;

    public function __construct(
        private TypeRegistryInterface $types,
    ) {
    }

    #[BeforeScenario]
    public function rememberFeature(BeforeScenarioScope $scope): void
    {
        $this->feature = $scope->getFeature();
    }

    #[Then('/^every type of the ("[^"]+") registry should be covered by the examples of this feature$/')]
    public function everyTypeOfTheRegistryShouldBeCovered(string $registry): void
    {
        $registry = $this->unquote($registry);
        $problems = $this->types->findCoverageProblems($registry, $this->rowsOfTheExamples($this->feature?->getFile()));

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf("The types of the %s registry and the examples do not match:\n%s", $registry, implode("\n", $problems)));
        }
    }

    /**
     * Every Studio permission of the category needs an example (column `permission`); examples of
     * other permissions (or none) are allowed.
     */
    #[Then('/^every Studio permission of the category ("[^"]+") should be covered by the examples of this feature$/')]
    public function everyStudioPermissionOfTheCategoryShouldBeCovered(string $category): void
    {
        $category = $this->unquote($category);
        $listing = new Definition\Listing();
        $listing->setCondition('category = ?', [$category]);
        $permissions = array_map(static fn (Definition $definition): string => (string) $definition->getKey(), $listing->load());

        if ([] === $permissions) {
            throw new \RuntimeException(sprintf('There are no Studio permissions of the category "%s".', $category));
        }

        $covered = array_column($this->rowsOfTheExamples($this->feature?->getFile()), 'permission');
        $missing = array_diff($permissions, $covered);

        if ([] !== $missing) {
            throw new \RuntimeException(sprintf(
                "These Studio permissions of the category %s have no example:\n- %s",
                $category,
                implode("\n- ", $missing),
            ));
        }
    }
}
