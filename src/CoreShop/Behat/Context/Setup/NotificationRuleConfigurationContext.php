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
use CoreShop\Behat\Context\Transform\ShippingContext as ShippingTransformContext;
use CoreShop\Behat\Context\Transform\StoreContext as StoreTransformContext;
use CoreShop\Bundle\CoreBundle\Fixtures\Data\Application\NotificationRulesFixture;
use CoreShop\Bundle\NotificationBundle\Form\Type\NotificationRuleActionType;
use CoreShop\Bundle\NotificationBundle\Form\Type\NotificationRuleConditionType;
use CoreShop\Bundle\ResourceBundle\Installer\ResourceInstallerInterface;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Notification\Model\NotificationRuleInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Resource\Model\ResourceInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use Doctrine\Persistence\ObjectManager;
use Pimcore\Model\Document;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Form\FormFactoryInterface;
use Webmozart\Assert\Assert;

/**
 * Notification rules as the storefront scenarios need them: active rules with conditions and actions from the JSON of
 * their configuration forms (like the other rule tables, {@see RuleConfigurationTrait}), and the mail documents and
 * notification rules a CoreShop installation brings. Types are written with their notification type, as the
 * registry names them: `order.orderTransition`, `user.mail`. Placeholders: `"{document:/en/mails/order}"` (id of an
 * email document by path), `"{store:Austria}"` (also as an object key: `{"{store:Austria}": {...}}`),
 * `"{carrier:Post}"`.
 */
final class NotificationRuleConfigurationContext implements Context
{
    use RuleConfigurationTrait;

    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private ObjectManager $objectManager,
        private FormFactoryInterface $formFactory,
        private FactoryInterface $notificationRuleFactory,
        private RepositoryInterface $notificationRuleRepository,
        private StoreTransformContext $stores,
        private ShippingTransformContext $shipping,
        private ResourceInstallerInterface $documentsInstaller,
        private NotificationRulesFixture $notificationRulesFixture,
    ) {
    }

    /**
     * What `coreshop:install` adds for the mails: the email documents of the FrontendBundle (`/<language>/shop/email/…`,
     * texts in de, en, it) and the notification rules of CoreBundle's `notification-rules.json` that send them.
     */
    #[Given('/^the site has the mail documents and notification rules of the installation$/')]
    public function theSiteHasTheMailDocumentsAndNotificationRulesOfTheInstallation(): void
    {
        $this->documentsInstaller->installResources(new NullOutput());
        $this->notificationRulesFixture->load($this->objectManager);

        // the fixture swallows its errors
        Assert::notEmpty($this->notificationRuleRepository->findAll(), 'The notification rules of the installation could not be loaded.');
    }

    #[Given('/^the site has an active notification rule ("[^"]+") for ("[^"]+")$/')]
    public function theSiteHasAnActiveNotificationRule(string $name, string $type): void
    {
        /** @var NotificationRuleInterface $rule */
        $rule = $this->notificationRuleFactory->createNew();
        $rule->setName(trim($name, '"'));
        $rule->setType(trim($type, '"'));
        $rule->setActive(true);
        $rule->setSort(count($this->notificationRuleRepository->findAll()) + 1);

        $this->objectManager->persist($rule);
        $this->objectManager->flush();

        $this->sharedStorage->set('notification-rule', $rule);
    }

    /**
     * One condition or action through its configuration form, the configuration as JSON at the end of the line.
     */
    #[Given('/^the notification rule ("[^"]+") has the (condition|action) ("[^"]+") configured as (.*)$/')]
    public function theNotificationRuleHasTheConfigured(string $name, string $kind, string $type, string $json): void
    {
        $rule = $this->getRule($name);
        $configuration = $this->notificationConfiguration($json);
        $type = trim($type, '"');

        if ('condition' === $kind) {
            $rule->addCondition($this->createRuleCondition($type, $configuration, NotificationRuleConditionType::class));
        } else {
            $rule->addAction($this->createRuleAction($type, $configuration, NotificationRuleActionType::class));
        }

        $this->objectManager->persist($rule);
        $this->objectManager->flush();
    }

    /**
     * A new active rule with one condition or action; the notification type of the rule is the one of the type
     * (`order.orderState` -> "order"), for data-driven features with the columns kind, type and configuration.
     */
    #[Given('/^the site has an active notification rule ("[^"]+") with the (condition|action) ("[^"]+") configured as (.*)$/')]
    public function theSiteHasAnActiveNotificationRuleWith(string $name, string $kind, string $type, string $json): void
    {
        $this->theSiteHasAnActiveNotificationRule($name, explode('.', trim($type, '"'))[0]);
        $this->theNotificationRuleHasTheConfigured($name, $kind, $type, $json);
    }

    /**
     * The action "mail" of the rule's notification type with the document for the language of its path
     * (`/en/mails/rule` -> en): it goes to the recipient of the notification (customer).
     */
    #[Given('/^the notification rule ("[^"]+") sends the mail document "([^"]+)"$/')]
    public function theNotificationRuleSendsTheMailDocument(string $name, string $path): void
    {
        $rule = $this->getRule($name);
        $language = explode('/', trim($path, '/'))[0];

        $this->theNotificationRuleHasTheConfigured(
            $name,
            'action',
            $rule->getType() . '.mail',
            (string) json_encode(['mails' => [$language => sprintf('{document:%s}', $path)]], \JSON_UNESCAPED_SLASHES),
        );
    }

    /**
     * Columns kind (condition, action), type, configuration (JSON).
     */
    #[Given('/^the notification rule ("[^"]+") has these conditions and actions:$/')]
    public function theNotificationRuleHasTheseConditionsAndActions(string $name, TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $this->theNotificationRuleHasTheConfigured($name, $row['kind'], $row['type'], $row['configuration'] ?? '');
        }
    }

    protected function referenceKinds(): string
    {
        return 'document|store|carrier';
    }

    protected function resolveReference(string $kind, string $name): int
    {
        if ('document' === $kind) {
            $document = Document::getByPath($name);
            Assert::isInstanceOf($document, Document\Email::class, sprintf('There is no email document "%s".', $name));

            return (int) $document->getId();
        }

        $entity = match ($kind) {
            'store' => $this->stores->getStoreByName($name),
            default => $this->shipping->getCarrierByName($name),
        };

        Assert::isInstanceOf($entity, ResourceInterface::class);

        return (int) $entity->getId();
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationConfiguration(string $json): array
    {
        // ids as object keys ("{store:Austria}": {...}) stay strings
        $json = (string) preg_replace_callback(
            '/"\{(' . $this->referenceKinds() . '):([^}]+)\}"(\s*:)/',
            fn (array $match): string => sprintf('"%d"%s', $this->resolveReference($match[1], $match[2]), $match[3]),
            $json,
        );

        return $this->ruleConfiguration($json);
    }

    private function getRule(string $name): NotificationRuleInterface
    {
        $rule = $this->notificationRuleRepository->findOneBy(['name' => trim($name, '"')]);

        Assert::isInstanceOf($rule, NotificationRuleInterface::class, sprintf('There is no notification rule %s.', $name));

        return $rule;
    }
}
