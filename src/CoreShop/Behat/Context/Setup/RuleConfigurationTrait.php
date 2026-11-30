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

use CoreShop\Component\Rule\Model\ActionInterface;
use CoreShop\Component\Rule\Model\ConditionInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Webmozart\Assert\Assert;

/**
 * Conditions and actions of any CoreShop rule from the JSON their configuration forms take (like Studio sends it),
 * for data-driven scenarios over all rule types. Ids are written as quoted placeholders `"{<kind>:<name>}"`, which
 * the using context resolves ({@see resolveReference()}); `"{date:-1 day}"` is a timestamp in milliseconds.
 *
 * @property FormFactoryInterface $formFactory
 */
trait RuleConfigurationTrait
{
    /**
     * The id of the entity a placeholder `"{<kind>:<name>}"` names.
     */
    abstract protected function resolveReference(string $kind, string $name): int;

    /**
     * Regular expression alternation of the placeholder kinds the context resolves (without "date").
     */
    abstract protected function referenceKinds(): string;

    /**
     * @return array<string, mixed>
     */
    protected function ruleConfiguration(string $json): array
    {
        if ('' === trim($json)) {
            return [];
        }

        $json = (string) preg_replace_callback(
            '/"\{(' . $this->referenceKinds() . '|date):([^}]+)\}"/',
            fn (array $match): string => (string) ('date' === $match[1] ?
                (new \DateTime($match[2]))->getTimestamp() * 1000 :
                $this->resolveReference($match[1], $match[2])),
            $json,
        );

        $configuration = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        Assert::isArray($configuration);

        return $configuration;
    }

    /**
     * A condition through the condition form of the rule type; a `nested` condition takes its conditions in the
     * configuration: `{"operator": "and", "conditions": [{"type": "amount", "configuration": {...}}]}`.
     *
     * @param array<string, mixed> $configuration
     */
    protected function createRuleCondition(string $type, array $configuration, string $formClass): ConditionInterface
    {
        $nested = null;

        if ('nested' === $type) {
            $nested = $configuration['conditions'] ?? [];
            $configuration['conditions'] = [];
        }

        $condition = $this->submitRuleForm($formClass, $type, $configuration);
        Assert::isInstanceOf($condition, ConditionInterface::class);

        if (null !== $nested) {
            $condition->setConfiguration(array_merge($condition->getConfiguration(), [
                'conditions' => array_map(
                    fn (array $entry): ConditionInterface => $this->createRuleCondition((string) $entry['type'], $entry['configuration'] ?? [], $formClass),
                    $nested,
                ),
            ]));
        }

        return $condition;
    }

    /**
     * @param array<string, mixed> $configuration
     */
    protected function createRuleAction(string $type, array $configuration, string $formClass): ActionInterface
    {
        $action = $this->submitRuleForm($formClass, $type, $configuration);
        Assert::isInstanceOf($action, ActionInterface::class);

        return $action;
    }

    /**
     * @param array<string, mixed> $configuration
     */
    protected function submitRuleForm(string $formClass, string $type, array $configuration): mixed
    {
        $form = $this->formFactory->createNamed('', $formClass);
        $form->submit(['type' => $type, 'configuration' => $configuration]);

        if (!$form->isValid()) {
            $errors = [];

            foreach ($form->getErrors(true) as $error) {
                $errors[] = $error->getOrigin()?->getName() . ': ' . $error->getMessage();
            }

            throw new \InvalidArgumentException(sprintf('The %s "%s" with %s is invalid: %s', $formClass, $type, json_encode($configuration), implode('; ', $errors)));
        }

        return $form->getData();
    }
}
