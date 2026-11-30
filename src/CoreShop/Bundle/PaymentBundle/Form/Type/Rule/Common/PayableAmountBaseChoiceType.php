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

namespace CoreShop\Bundle\PaymentBundle\Form\Type\Rule\Common;

use CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Setting `base` of percentage fees and amount conditions of payment provider rules: the amount paid through the
 * payment provider (after credit vouchers, the default) or the full order total.
 */
final class PayableAmountBaseChoiceType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'coreshop_payment_rule_base',
            'choices' => [
                'coreshop_payment_rule_base_amount_to_pay' => PayableAmountResolverInterface::BASE_AMOUNT_TO_PAY,
                'coreshop_payment_rule_base_order_total' => PayableAmountResolverInterface::BASE_ORDER_TOTAL,
            ],
            'choice_translation_domain' => 'studio',
            'required' => false,
            'placeholder' => false,
            'empty_data' => PayableAmountResolverInterface::BASE_AMOUNT_TO_PAY,
            'studio_default' => PayableAmountResolverInterface::BASE_AMOUNT_TO_PAY,
        ]);
    }

    public function getParent(): string
    {
        return ChoiceType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_payment_rule_base';
    }
}
