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
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use CoreShop\Behat\Context\Transform\CartPriceRuleContext as CartPriceRuleTransformContext;
use CoreShop\Behat\Context\Transform\CategoryContext as CategoryTransformContext;
use CoreShop\Behat\Context\Transform\CountryContext as CountryTransformContext;
use CoreShop\Behat\Context\Transform\CurrencyContext as CurrencyTransformContext;
use CoreShop\Behat\Context\Transform\CustomerContext as CustomerTransformContext;
use CoreShop\Behat\Context\Transform\CustomerGroupContext as CustomerGroupTransformContext;
use CoreShop\Behat\Context\Transform\ProductContext as ProductTransformContext;
use CoreShop\Behat\Context\Transform\ShippingContext as ShippingTransformContext;
use CoreShop\Behat\Context\Transform\StoreContext as StoreTransformContext;
use CoreShop\Behat\Context\Transform\ZoneContext as ZoneTransformContext;
use CoreShop\Bundle\OrderBundle\Form\Type\CartItemPriceRuleActionType;
use CoreShop\Bundle\OrderBundle\Form\Type\CartItemPriceRuleConditionType;
use CoreShop\Bundle\OrderBundle\Form\Type\CartPriceRuleActionType;
use CoreShop\Bundle\OrderBundle\Form\Type\CartPriceRuleConditionType;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Order\Model\CartPriceRuleInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use CoreShop\Component\Resource\Model\ResourceInterface;
use CoreShop\Component\Rule\Model\ActionInterface;
use CoreShop\Component\Rule\Model\ConditionInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Form\FormFactoryInterface;
use Webmozart\Assert\Assert;

/**
 * Any condition and action of the cart price rule of the scenario from a table, for data-driven
 * scenarios over all rule types. The configuration is the JSON the type's configuration form takes
 * (like Studio sends it). Ids are written as placeholders, in quotes: `"{product:T-Shirt}"`,
 * `"{category:Shoes}"`, `"{currency:EUR}"`, `"{country:Austria}"`, `"{zone:Europe}"`,
 * `"{store:Austria}"`, `"{carrier:Post}"`, `"{cart rule:Other Rule}"`, `"{customer:john@example.com}"`,
 * `"{customer group:VIP}"`; `"{date:-1 day}"` is a timestamp in milliseconds (timespan).
 */
final class CartPriceRuleConfigurationContext implements Context
{
    use RuleConfigurationTrait;

    private ?ActionInterface $cartItemAction = null;

    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private ObjectManager $objectManager,
        private FormFactoryInterface $formFactory,
        private CartPriceRuleVoucherRepositoryInterface $voucherCodeRepository,
        private ProductTransformContext $products,
        private CategoryTransformContext $categories,
        private CurrencyTransformContext $currencies,
        private CountryTransformContext $countries,
        private ZoneTransformContext $zones,
        private StoreTransformContext $stores,
        private ShippingTransformContext $carriers,
        private CartPriceRuleTransformContext $cartPriceRules,
        private CustomerTransformContext $customers,
        private CustomerGroupTransformContext $customerGroups,
    ) {
    }

    #[BeforeScenario]
    public function forgetTheCartItemAction(): void
    {
        $this->cartItemAction = null;
    }

    /**
     * The rule of the scenario (`the cart rule`) or one by name (`the cart rule "Spring"`).
     * Kinds: `condition`, `action` (of the rule), `item condition`, `item action` (of the last
     * `cartItemAction` action of the table). A `nested` condition takes its conditions in the
     * configuration: `{"operator": "and", "conditions": [{"type": "amount", "configuration": {...}}]}`.
     */
    #[Given('/^the (cart rule(?: "[^"]+")?) has these conditions and actions:$/')]
    public function theCartRuleHasTheseConditionsAndActions(CartPriceRuleInterface $rule, TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $configuration = $this->configuration($row['configuration'] ?? '');

            switch ($row['kind']) {
                case 'condition':
                    $rule->addCondition($this->createCondition($row['type'], $configuration, CartPriceRuleConditionType::class));

                    break;
                case 'action':
                    $action = $this->createAction($row['type'], $configuration, CartPriceRuleActionType::class);
                    $rule->addAction($action);

                    if ('cartItemAction' === $row['type']) {
                        $this->cartItemAction = $action;
                    }

                    break;
                case 'item condition':
                case 'item action':
                    Assert::notNull($this->cartItemAction, sprintf('An %s needs a cartItemAction action before it.', $row['kind']));

                    $key = 'item condition' === $row['kind'] ? 'conditions' : 'actions';
                    $entry = 'conditions' === $key ?
                        $this->createCondition($row['type'], $configuration, CartItemPriceRuleConditionType::class) :
                        $this->createAction($row['type'], $configuration, CartItemPriceRuleActionType::class);

                    $itemConfiguration = $this->cartItemAction->getConfiguration();
                    $itemConfiguration[$key][] = $entry;
                    $this->cartItemAction->setConfiguration($itemConfiguration);

                    break;
                default:
                    throw new \InvalidArgumentException(sprintf('Unknown kind "%s" (condition, action, item condition, item action).', $row['kind']));
            }
        }

        $this->objectManager->persist($rule);
        $this->objectManager->flush();
    }

    /**
     * How often a voucher code has been redeemed (orders placed with it).
     */
    #[Given('/^the voucher code ("[^"]+") has been used (\d+) times?$/')]
    public function theVoucherCodeHasBeenUsed(string $code, string $uses): void
    {
        $voucherCode = $this->voucherCodeRepository->findByCode(trim($code, '"'));
        Assert::isInstanceOf($voucherCode, CartPriceRuleVoucherCodeInterface::class, sprintf('There is no voucher code %s.', $code));

        $voucherCode->setUses((int) $uses);
        $voucherCode->setUsed((int) $uses > 0);

        $this->objectManager->persist($voucherCode);
        $this->objectManager->flush();
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function createCondition(string $type, array $configuration, string $formClass): ConditionInterface
    {
        return $this->createRuleCondition($type, $configuration, $formClass);
    }

    /**
     * @param array<string, mixed> $configuration
     */
    private function createAction(string $type, array $configuration, string $formClass): ActionInterface
    {
        if ('cartItemAction' === $type) {
            $configuration += ['conditions' => [], 'actions' => []];
        }

        return $this->createRuleAction($type, $configuration, $formClass);
    }

    /**
     * @return array<string, mixed>
     */
    private function configuration(string $json): array
    {
        return $this->ruleConfiguration($json);
    }

    protected function referenceKinds(): string
    {
        return 'product|category|currency|country|zone|store|carrier|cart rule|customer|customer group';
    }

    protected function resolveReference(string $kind, string $value): int
    {
        $entity = match ($kind) {
            'product' => $this->products->getProductByName($value),
            'category' => $this->categories->getCategoryByName($value),
            'currency' => $this->currencies->getCurrencyByIso($value),
            'country' => $this->countries->getCountryByName($value),
            'zone' => $this->zones->getZoneByName($value),
            'store' => $this->stores->getStoreByName($value),
            'carrier' => $this->carriers->getCarrierByName($value),
            'cart rule' => $this->cartPriceRules->getCartPriceRuleByProductAndName($value),
            'customer' => $this->customers->getCustomerByEmail($value),
            default => $this->customerGroups->getCustomerGroupBName($value),
        };

        Assert::isInstanceOf($entity, ResourceInterface::class);

        return (int) $entity->getId();
    }
}
