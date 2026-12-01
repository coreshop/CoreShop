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
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Notification\Model\NotificationRuleInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use CoreShop\Component\Rule\Model\ActionInterface;
use CoreShop\Component\Rule\Model\ConditionInterface;
use Doctrine\Persistence\ObjectManager;
use Webmozart\Assert\Assert;

final class NotificationRuleContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private ObjectManager $objectManager,
        private FactoryInterface $notificationRuleFactory,
        private RepositoryInterface $notificationRuleRepository,
        private FactoryInterface $conditionFactory,
        private FactoryInterface $actionFactory,
    ) {
    }

    /**
     * The type is one of the notification types: order, quote, shipment, invoice, payment, user.
     */
    #[Given('/^the site has a notification rule ("[^"]+") for ("[^"]+")$/')]
    public function theSiteHasANotificationRule(string $name, string $type): void
    {
        /** @var NotificationRuleInterface $rule */
        $rule = $this->notificationRuleFactory->createNew();
        $rule->setName(trim($name, '"'));
        $rule->setType(trim($type, '"'));
        $rule->setActive(false);
        $rule->setSort(count($this->notificationRuleRepository->findAll()) + 1);

        $this->objectManager->persist($rule);
        $this->objectManager->flush();

        $this->sharedStorage->set('notification-rule', $rule);
    }

    #[Given('/^the notification rule ("[^"]+") is active$/')]
    public function theNotificationRuleIsActive(string $name): void
    {
        $rule = $this->getRule($name);
        $rule->setActive(true);

        $this->objectManager->persist($rule);
        $this->objectManager->flush();
    }

    /**
     * The table lists the keys of the configuration and their values, the way they are stored.
     */
    #[Given('/^the notification rule ("[^"]+") has a condition ("[^"]+") configured with:$/')]
    public function theNotificationRuleHasACondition(string $name, string $type, TableNode $table): void
    {
        /** @var ConditionInterface $condition */
        $condition = $this->conditionFactory->createNew();
        $condition->setType(trim($type, '"'));
        $condition->setConfiguration($this->readConfiguration($table));

        $rule = $this->getRule($name);
        $rule->addCondition($condition);

        $this->objectManager->persist($rule);
        $this->objectManager->flush();
    }

    #[Given('/^the notification rule ("[^"]+") has an action ("[^"]+") configured with:$/')]
    public function theNotificationRuleHasAnAction(string $name, string $type, TableNode $table): void
    {
        /** @var ActionInterface $action */
        $action = $this->actionFactory->createNew();
        $action->setType(trim($type, '"'));
        $action->setConfiguration($this->readConfiguration($table));

        $rule = $this->getRule($name);
        $rule->addAction($action);

        $this->objectManager->persist($rule);
        $this->objectManager->flush();
    }

    private function getRule(string $name): NotificationRuleInterface
    {
        $rule = $this->notificationRuleRepository->findOneBy(['name' => trim($name, '"')]);

        Assert::isInstanceOf($rule, NotificationRuleInterface::class);

        return $rule;
    }

    /**
     * @return array<string, mixed>
     */
    private function readConfiguration(TableNode $table): array
    {
        $configuration = [];

        foreach ($table->getRowsHash() as $key => $value) {
            $configuration[(string) $key] = match (true) {
                'true' === $value => true,
                'false' === $value => false,
                is_numeric($value) => $value + 0,
                default => $value,
            };
        }

        return $configuration;
    }
}
