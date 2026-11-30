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

namespace CoreShop\Bundle\PaymentBundle\Form\Type\Rule\Condition;

use CoreShop\Bundle\MoneyBundle\Form\Type\MoneyType;
use CoreShop\Bundle\PaymentBundle\Form\Type\Rule\Common\PayableAmountBaseChoiceType;
use CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;

final class AmountConfigurationType extends AbstractType
{
    /**
     * @param string[] $validationGroups
     */
    public function __construct(
        protected array $validationGroups,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('minAmount', MoneyType::class, [
                'label' => 'coreshop_condition_amount_minAmount',
                'constraints' => [
                    new NotBlank(groups: $this->validationGroups),
                    new Type(type: 'numeric', groups: $this->validationGroups),
                    new GreaterThanOrEqual(value: 0, groups: $this->validationGroups),
                ],
            ])
            ->add('maxAmount', MoneyType::class, [
                'label' => 'coreshop_condition_amount_maxAmount',
                'constraints' => [
                    new NotBlank(groups: $this->validationGroups),
                    new Type(type: 'numeric', groups: $this->validationGroups),
                ],
            ])
            ->add('gross', CheckboxType::class, [
                'label' => 'coreshop_condition_amount_gross',
            ])
            ->add('useTotal', CheckboxType::class, [
                'label' => 'coreshop_condition_amount_use_total',
            ])
            ->add(PayableAmountResolverInterface::CONFIGURATION_KEY, PayableAmountBaseChoiceType::class)
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_payment_provider_rule_condition_amount';
    }
}
