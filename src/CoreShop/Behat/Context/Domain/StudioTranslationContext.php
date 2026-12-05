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
use Behat\Step\Then;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Checks that Studio can name everything the container registers, in the `studio` domain Studio
 * translates in: the condition and action types of every rule engine (Studio shows them as
 * `coreshop_condition_<type>` / `coreshop_action_<type>`), the interpreters, getters, workers and
 * filter conditions of the index and filter editors (`coreshop_index_interpreter_type_<type>`,
 * `coreshop_index_getter_type_<type>`, `coreshop_index_worker_type_<type>`,
 * `coreshop_filter_condition_type_<type>`) and the states and transitions of the
 * CoreShop workflows (`coreshop_workflow_state_<workflow>_<state>`,
 * `coreshop_workflow_transition_<workflow>_<transition>`).
 *
 * A key counts only when the language defines it itself: a German UI falling back to the English
 * text is a missing translation as well.
 */
final class StudioTranslationContext implements Context
{
    private const DOMAIN = 'studio';

    /**
     * Rule engines whose conditions and actions Studio shows as types of a rule, and the
     * translation key of their types. The actions of the quantity price rules are the calculation
     * behaviours of a range.
     */
    private const RULE_ENGINES = [
        'cart_price_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
        'cart_item_price_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
        'product_price_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
        'product_specific_price_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
        'product_quantity_price_rules' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_product_quantity_price_rules_behaviour_%s'],
        'shipping_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
        'payment_provider_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
        'notification_rule' => ['conditions' => 'coreshop_condition_%s', 'actions' => 'coreshop_action_%s'],
    ];

    /**
     * Types of the index and filter editors (container parameter => translation key, what it is).
     * Pre-conditions and conditions of a filter share their types and their names.
     */
    private const INDEX_TYPES = [
        'coreshop.index.interpreters' => ['coreshop_index_interpreter_type_%s', 'index interpreter'],
        'coreshop.index.getters' => ['coreshop_index_getter_type_%s', 'index getter'],
        'coreshop.index.workers' => ['coreshop_index_worker_type_%s', 'index worker'],
        'coreshop.filter.pre_condition_types' => ['coreshop_filter_condition_type_%s', 'filter pre-condition'],
        'coreshop.filter.user_condition_types' => ['coreshop_filter_condition_type_%s', 'filter condition'],
    ];

    /**
     * Types only the Behat suites register (a custom type of a project shows its identifier).
     */
    private const TEST_TYPES = [
        'coreshop.index.interpreters' => ['custom_relational'],
    ];

    /**
     * @param iterable<WorkflowInterface> $workflows the CoreShop workflows (`state_machine.<name>`
     *                                               services, listed in the service definition)
     */
    public function __construct(
        private ParameterBagInterface $parameterBag,
        private TranslatorBagInterface $translator,
        private iterable $workflows,
    ) {
    }

    #[Then('/^every condition and action type of the rule engines should have a Studio translation in "([^"]+)"$/')]
    public function everyRuleTypeShouldHaveAStudioTranslation(string $locales): void
    {
        $keys = [];

        foreach (self::RULE_ENGINES as $engine => $kinds) {
            foreach ($kinds as $kind => $keyFormat) {
                $parameter = sprintf('coreshop.%s.%s', $engine, $kind);

                if (!$this->parameterBag->has($parameter)) {
                    throw new \RuntimeException(sprintf('The container has no parameter "%s".', $parameter));
                }

                foreach (array_keys((array) $this->parameterBag->get($parameter)) as $type) {
                    // notification rules: "<notification type>.<type>"
                    $type = str_contains((string) $type, '.') ? substr((string) $type, strpos((string) $type, '.') + 1) : (string) $type;
                    $keys[sprintf($keyFormat, $type)][] = sprintf('%s %s "%s"', $engine, substr($kind, 0, -1), $type);
                }
            }
        }

        $this->assertTranslated($keys, $locales);
    }

    #[Then('/^every interpreter, getter, worker and filter condition type of the indices should have a Studio translation in "([^"]+)"$/')]
    public function everyIndexTypeShouldHaveAStudioTranslation(string $locales): void
    {
        $keys = [];

        foreach (self::INDEX_TYPES as $parameter => [$keyFormat, $name]) {
            if (!$this->parameterBag->has($parameter)) {
                throw new \RuntimeException(sprintf('The container has no parameter "%s".', $parameter));
            }

            foreach (array_keys((array) $this->parameterBag->get($parameter)) as $type) {
                if (in_array((string) $type, self::TEST_TYPES[$parameter] ?? [], true)) {
                    continue;
                }

                $keys[sprintf($keyFormat, $type)][] = sprintf('%s "%s"', $name, $type);
            }
        }

        $this->assertTranslated($keys, $locales);
    }

    #[Then('/^every state and transition of the CoreShop workflows should have a Studio translation in "([^"]+)"$/')]
    public function everyWorkflowStateShouldHaveAStudioTranslation(string $locales): void
    {
        /** @var string[] $names */
        $names = $this->parameterBag->get('coreshop.state_machines');
        $keys = [];
        $found = [];

        foreach ($this->workflows as $workflow) {
            if (!in_array($workflow->getName(), $names, true)) {
                continue;
            }

            $found[] = $workflow->getName();
            $definition = $workflow->getDefinition();

            foreach (array_keys($definition->getPlaces()) as $place) {
                $keys[sprintf('coreshop_workflow_state_%s_%s', $workflow->getName(), $place)][] = sprintf('state "%s" of %s', $place, $workflow->getName());
            }

            foreach ($definition->getTransitions() as $transition) {
                $keys[sprintf('coreshop_workflow_transition_%s_%s', $workflow->getName(), $transition->getName())][] = sprintf('transition "%s" of %s', $transition->getName(), $workflow->getName());
            }
        }

        $missingWorkflows = array_diff($names, $found);
        if ([] !== $missingWorkflows) {
            throw new \RuntimeException(sprintf('The workflows "%s" are not checked: add their services (state_machine.<name>) to the arguments of coreshop.behat.context.domain.studio_translation.', implode('", "', $missingWorkflows)));
        }

        $this->assertTranslated($keys, $locales);
    }

    /**
     * @param array<string, string[]> $keys translation key => what it names
     */
    private function assertTranslated(array $keys, string $locales): void
    {
        if ([] === $keys) {
            throw new \RuntimeException('Nothing to check.');
        }

        $problems = [];

        foreach (array_map('trim', explode(',', $locales)) as $locale) {
            $catalogue = $this->translator->getCatalogue($locale);

            foreach ($keys as $key => $names) {
                if (!$catalogue->defines($key, self::DOMAIN) || '' === trim((string) $catalogue->get($key, self::DOMAIN))) {
                    $problems[] = sprintf('%s: %s (%s)', $locale, $key, implode(', ', array_unique($names)));
                }
            }
        }

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf(
                "%d translations are missing in the \"%s\" domain:\n  %s",
                count($problems),
                self::DOMAIN,
                implode("\n  ", $problems),
            ));
        }
    }
}
