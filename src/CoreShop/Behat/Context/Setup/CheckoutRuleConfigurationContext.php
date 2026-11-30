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
use CoreShop\Behat\Context\Transform\CategoryContext as CategoryTransformContext;
use CoreShop\Behat\Context\Transform\CountryContext as CountryTransformContext;
use CoreShop\Behat\Context\Transform\CurrencyContext as CurrencyTransformContext;
use CoreShop\Behat\Context\Transform\CustomerContext as CustomerTransformContext;
use CoreShop\Behat\Context\Transform\CustomerGroupContext as CustomerGroupTransformContext;
use CoreShop\Behat\Context\Transform\PaymentContext as PaymentTransformContext;
use CoreShop\Behat\Context\Transform\ProductContext as ProductTransformContext;
use CoreShop\Behat\Context\Transform\ShippingContext as ShippingTransformContext;
use CoreShop\Behat\Context\Transform\StoreContext as StoreTransformContext;
use CoreShop\Behat\Context\Transform\ZoneContext as ZoneTransformContext;
use CoreShop\Bundle\PaymentBundle\Form\Type\PaymentProviderRuleActionType;
use CoreShop\Bundle\PaymentBundle\Form\Type\PaymentProviderRuleConditionType;
use CoreShop\Bundle\ShippingBundle\Form\Type\ShippingRuleActionType;
use CoreShop\Bundle\ShippingBundle\Form\Type\ShippingRuleConditionType;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\CarrierInterface;
use CoreShop\Component\Core\Model\PaymentProviderInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Payment\Model\PaymentProviderRuleGroupInterface;
use CoreShop\Component\Payment\Model\PaymentProviderRuleInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Resource\Model\ResourceInterface;
use CoreShop\Component\Rule\Model\RuleInterface;
use CoreShop\Component\Shipping\Model\ShippingRuleGroupInterface;
use CoreShop\Component\Shipping\Model\ShippingRuleInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Form\FormFactoryInterface;
use Webmozart\Assert\Assert;

/**
 * Shipping rules and payment provider rules from a table, like the cart price rules of
 * {@see CartPriceRuleConfigurationContext}: kind `condition` or `action`, the type and the JSON of its
 * configuration form. Placeholders: `"{product:T-Shirt}"`, `"{category:Shirts}"`, `"{currency:EUR}"`,
 * `"{country:Austria}"`, `"{zone:Europe}"`, `"{store:Austria}"`, `"{carrier:Post}"`,
 * `"{customer:john@example.com}"`, `"{customer group:VIP}"`, `"{shipping rule:Other}"`,
 * `"{payment provider rule:Other}"`.
 */
final class CheckoutRuleConfigurationContext implements Context
{
    use RuleConfigurationTrait;

    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private ObjectManager $objectManager,
        private FormFactoryInterface $formFactory,
        private FactoryInterface $shippingRuleFactory,
        private FactoryInterface $shippingRuleGroupFactory,
        private FactoryInterface $paymentProviderRuleFactory,
        private FactoryInterface $paymentProviderRuleGroupFactory,
        private ProductTransformContext $products,
        private CategoryTransformContext $categories,
        private CurrencyTransformContext $currencies,
        private CountryTransformContext $countries,
        private ZoneTransformContext $zones,
        private StoreTransformContext $stores,
        private ShippingTransformContext $shipping,
        private PaymentTransformContext $payment,
        private CustomerTransformContext $customers,
        private CustomerGroupTransformContext $customerGroups,
    ) {
    }

    #[Given('/^the (shipping rule(?: "[^"]+")?) has these conditions and actions:$/')]
    public function theShippingRuleHasTheseConditionsAndActions(ShippingRuleInterface $rule, TableNode $table): void
    {
        $this->configureRule($rule, $table, ShippingRuleConditionType::class, ShippingRuleActionType::class);
    }

    #[Given('/^the (payment-provider-rule(?: "[^"]+")?) has these conditions and actions:$/')]
    public function thePaymentProviderRuleHasTheseConditionsAndActions(PaymentProviderRuleInterface $rule, TableNode $table): void
    {
        $this->configureRule($rule, $table, PaymentProviderRuleConditionType::class, PaymentProviderRuleActionType::class);
    }

    /**
     * A new active shipping rule "<carrier> rule" with these conditions and actions, added to the carrier after
     * its other rules: the carrier is offered while one of its rules is valid (a carrier without rules always).
     */
    #[Given('/^the (carrier "[^"]+") ships with a rule that has these conditions and actions:$/')]
    public function theCarrierShipsWithARule(CarrierInterface $carrier, TableNode $table): void
    {
        /** @var ShippingRuleInterface $rule */
        $rule = $this->shippingRuleFactory->createNew();
        $rule->setName(sprintf('%s rule', $carrier->getIdentifier()));
        $rule->setActive(true);
        $this->configureRule($rule, $table, ShippingRuleConditionType::class, ShippingRuleActionType::class);

        /** @var ShippingRuleGroupInterface $group */
        $group = $this->shippingRuleGroupFactory->createNew();
        $group->setShippingRule($rule);
        $group->setPriority(count($carrier->getShippingRules()) + 1);
        $carrier->addShippingRule($group);

        $this->objectManager->persist($group);
        $this->objectManager->persist($carrier);
        $this->objectManager->flush();

        $this->sharedStorage->set('shipping-rule', $rule);
    }

    /**
     * A new active payment provider rule "<identifier> rule" with these conditions and actions, added to the
     * provider: the provider is offered while one of its rules is valid (a provider without rules always); the
     * price actions of the valid rule are the payment fee.
     */
    #[Given('/^the (payment provider "[^"]+") is offered with a rule that has these conditions and actions:$/')]
    public function thePaymentProviderIsOfferedWithARule(PaymentProviderInterface $paymentProvider, TableNode $table): void
    {
        /** @var PaymentProviderRuleInterface $rule */
        $rule = $this->paymentProviderRuleFactory->createNew();
        $rule->setName(sprintf('%s rule', $paymentProvider->getIdentifier()));
        $rule->setActive(true);
        $this->configureRule($rule, $table, PaymentProviderRuleConditionType::class, PaymentProviderRuleActionType::class);

        /** @var PaymentProviderRuleGroupInterface $group */
        $group = $this->paymentProviderRuleGroupFactory->createNew();
        $group->setPaymentProviderRule($rule);
        $group->setPriority(count($paymentProvider->getPaymentProviderRules()) + 1);
        $group->setPaymentProvider($paymentProvider);
        $paymentProvider->addPaymentProviderRule($group);

        $this->objectManager->persist($group);
        $this->objectManager->persist($paymentProvider);
        $this->objectManager->flush();

        $this->sharedStorage->set('payment-provider-rule', $rule);
    }

    #[Given('/^the (carrier "[^"]+") has the description ("[^"]+")$/')]
    public function theCarrierHasTheDescription(CarrierInterface $carrier, string $description): void
    {
        $carrier->setDescription(trim($description, '"'), 'en');

        $this->objectManager->persist($carrier);
        $this->objectManager->flush();
    }

    /**
     * Digital products need no shipping: a cart of digital products only skips the shipping step.
     */
    #[Given('/^the (product "[^"]+") is a digital product$/')]
    #[Given('/^the (product) is a digital product$/')]
    public function theProductIsADigitalProduct(ProductInterface $product): void
    {
        $product->setDigitalProduct(true);
        $product->save();
    }

    private function configureRule(RuleInterface $rule, TableNode $table, string $conditionForm, string $actionForm): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $configuration = $this->ruleConfiguration($row['configuration'] ?? '');

            match ($row['kind']) {
                'condition' => $rule->addCondition($this->createRuleCondition($row['type'], $configuration, $conditionForm)),
                'action' => $rule->addAction($this->createRuleAction($row['type'], $configuration, $actionForm)),
                default => throw new \InvalidArgumentException(sprintf('Unknown kind "%s" (condition, action).', $row['kind'])),
            };
        }

        $this->objectManager->persist($rule);
        $this->objectManager->flush();
    }

    protected function referenceKinds(): string
    {
        return 'product|category|currency|country|zone|store|carrier|customer group|customer|shipping rule|payment provider rule';
    }

    protected function resolveReference(string $kind, string $name): int
    {
        $entity = match ($kind) {
            'product' => $this->products->getProductByName($name),
            'category' => $this->categories->getCategoryByName($name),
            'currency' => $this->currencies->getCurrencyByIso($name),
            'country' => $this->countries->getCountryByName($name),
            'zone' => $this->zones->getZoneByName($name),
            'store' => $this->stores->getStoreByName($name),
            'carrier' => $this->shipping->getCarrierByName($name),
            'customer' => $this->customers->getCustomerByEmail($name),
            'customer group' => $this->customerGroups->getCustomerGroupBName($name),
            'shipping rule' => $this->shipping->getShippingRuleByName($name),
            default => $this->payment->getPaymentProviderRuleByName($name),
        };

        Assert::isInstanceOf($entity, ResourceInterface::class);

        return (int) $entity->getId();
    }
}
