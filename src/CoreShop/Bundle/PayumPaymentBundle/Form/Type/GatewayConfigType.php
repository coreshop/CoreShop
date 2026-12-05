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

namespace CoreShop\Bundle\PayumPaymentBundle\Form\Type;

use CoreShop\Bundle\ResourceBundle\Form\Registry\FormTypeRegistryInterface;
use CoreShop\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Payum\Core\Model\GatewayConfigInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;

final class GatewayConfigType extends AbstractResourceType
{
    public function __construct(
        string $dataClass,
        array $validationGroups,
        private FormTypeRegistryInterface $gatewayConfigurationTypeRegistry,
    ) {
        parent::__construct($dataClass, $validationGroups);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('factoryName', TextType::class, [
                'label' => 'coreshop_payment_provider_factory',
            ])
            ->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
                $gatewayConfig = $event->getData();

                if (!$gatewayConfig instanceof GatewayConfigInterface) {
                    return;
                }

                /** @psalm-suppress DeprecatedMethod CoreShop stores the factory name on the gateway config */
                $this->addConfigForm($event->getForm(), $gatewayConfig->getFactoryName());
            })
            // A new gateway config (or one that gets another factory) has no "config" form yet, or
            // the one of its former factory: add the one of the submitted factory, otherwise the
            // settings of the gateway would be dropped as extra fields without an error.
            ->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
                $data = $event->getData();

                if (!is_array($data) || !isset($data['factoryName']) || !is_string($data['factoryName'])) {
                    return;
                }

                $this->addConfigForm($event->getForm(), $data['factoryName']);
            })
        ;
    }

    private function addConfigForm(FormInterface $form, ?string $factoryName): void
    {
        if (null === $factoryName || '' === $factoryName) {
            return;
        }

        /** @psalm-suppress DeprecatedMethod */
        if (!$this->gatewayConfigurationTypeRegistry->has('gateway_config', $factoryName)) {
            return;
        }

        /** @psalm-suppress DeprecatedMethod */
        $configType = $this->gatewayConfigurationTypeRegistry->get('gateway_config', $factoryName);

        if ($form->has('config') && $form->get('config')->getConfig()->getType()->getInnerType()::class === $configType) {
            return;
        }

        $form->add('config', $configType, [
            'auto_initialize' => false,
        ]);
    }
}
