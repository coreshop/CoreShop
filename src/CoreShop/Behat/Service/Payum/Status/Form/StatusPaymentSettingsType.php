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

namespace CoreShop\Behat\Service\Payum\Status\Form;

use CoreShop\Behat\Service\Payum\Status\StatusGatewayFactory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Payment settings of the gateway "behat_status" in the checkout and on the revise page: the status the payment
 * ends in.
 */
final class StatusPaymentSettingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('outcome', ChoiceType::class, [
            'label' => 'Outcome',
            'choices' => array_combine(StatusGatewayFactory::OUTCOMES, StatusGatewayFactory::OUTCOMES),
            'translation_domain' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_behat_status_payment_settings';
    }
}
