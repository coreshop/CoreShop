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

namespace CoreShop\Behat\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Context\Ui\Frontend\FeatureExamplesTrait;
use CoreShop\Bundle\TestBundle\Registry\TypeRegistryInterface;

/**
 * Completeness check of the data-driven cart price rule scenarios: every condition and action type
 * registered for cart price rules (`coreshop.cart_price_rule.condition|action`) and for the cart
 * item rules of a `cartItemAction` (`coreshop.cart_item_price_rule.condition|action`) has an example.
 * The types are those of the type registry "cart price rule" of the testing kit (CoreShop's Behat
 * services.yml); the step is the CoreShop phrasing of
 * `every type of the "cart price rule" registry should be covered by the examples of this feature`.
 */
final class CartRulesContext implements Context
{
    use FeatureExamplesTrait;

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

    /**
     * The columns `kind` (`condition`, `action`, `item condition`, `item action`) and `type` of all
     * `Examples:` tables of the feature (`@wip` ones included).
     */
    #[Then('/^every cart price rule condition and action should be covered by the examples of this feature$/')]
    public function everyCartPriceRuleConditionAndActionShouldBeCovered(): void
    {
        $problems = $this->types->findCoverageProblems('cart price rule', $this->rowsOfTheExamples($this->feature?->getFile()));

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf("The cart price rule types and the examples do not match:\n%s", implode("\n", $problems)));
        }
    }
}
