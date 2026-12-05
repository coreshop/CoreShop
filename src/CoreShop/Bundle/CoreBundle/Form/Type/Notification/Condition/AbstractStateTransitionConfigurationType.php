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

namespace CoreShop\Bundle\CoreBundle\Form\Type\Notification\Condition;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Workflow\WorkflowInterface;

abstract class AbstractStateTransitionConfigurationType extends AbstractType
{
    public function __construct(
        private readonly WorkflowInterface $workflow,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $names = array_map(
            static fn ($transition) => $transition->getName(),
            $this->workflow->getDefinition()->getTransitions(),
        );
        $unique = array_values(array_unique($names));
        // label => value: the label is the translation key of the transition ("Request Payment")
        $labels = array_map(
            fn (string $transition): string => sprintf('coreshop_workflow_transition_%s_%s', $this->workflow->getName(), $transition),
            $unique,
        );
        $choices = array_combine($labels, $unique);

        $builder->add('transition', ChoiceType::class, [
            'label' => 'coreshop_select_transition',
            'choices' => $choices,
            'placeholder' => null,
        ]);
    }
}
