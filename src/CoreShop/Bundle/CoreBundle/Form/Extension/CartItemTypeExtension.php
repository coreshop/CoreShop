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

namespace CoreShop\Bundle\CoreBundle\Form\Extension;

use CoreShop\Bundle\OrderBundle\Form\Type\CartItemType;
use CoreShop\Bundle\OrderBundle\Form\Type\QuantityType;
use CoreShop\Bundle\ProductBundle\Form\Type\Unit\ProductUnitDefinitionsChoiceType;
use CoreShop\Component\Core\Model\OrderItemInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Product\Model\ProductUnitDefinitionInterface;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * The quantity field of a cart item follows the unit of the item: its step and precision come from the unit
 * of the item, or from the default unit of the product while a new item has none yet, and a quantity with
 * more decimal places than the unit chosen in the same form allows (none without units) is rejected.
 * With `allow_units` (the add-to-cart form) the form also offers the units of the product.
 */
final class CartItemTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private array $validationGroups = ['coreshop'],
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $allowUnits = (bool) $options['allow_units'];

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($allowUnits): void {
            $data = $event->getData();
            $form = $event->getForm();

            if (!$data instanceof OrderItemInterface) {
                return;
            }

            /** @var ProductInterface|null $product */
            $product = $data->getProduct();
            if (!$product instanceof ProductInterface) {
                return;
            }

            $offerUnits = $allowUnits && $product->hasUnitDefinitions();
            $unitDefinition = $data->hasUnitDefinition() ? $data->getUnitDefinition() : null;

            if (null === $unitDefinition && $offerUnits) {
                $unitDefinition = $product->getUnitDefinitions()?->getDefaultUnitDefinition();
            }

            $constraints = $form->has('quantity') ? $form->get('quantity')->getConfig()->getOption('constraints', []) : [];
            $constraints[] = new Callback(
                callback: function (mixed $quantity, ExecutionContextInterface $context) use ($form, $data): void {
                    $this->validatePrecision($quantity, $context, $form, $data);
                },
                groups: $this->validationGroups,
            );

            $form
                ->remove('quantity')
                ->add('quantity', QuantityType::class, [
                    'html5' => true,
                    'unit_definition' => $unitDefinition instanceof ProductUnitDefinitionInterface ? $unitDefinition : null,
                    'label' => 'coreshop.ui.quantity',
                    'disabled' => (bool) $data->getIsGiftItem(),
                    'constraints' => $constraints,
                ])
            ;

            if (!$offerUnits) {
                return;
            }

            $form->add('unitDefinition', ProductUnitDefinitionsChoiceType::class, [
                'product' => $product,
                'required' => false,
                'label' => null,
            ]);
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('allow_units', false);
    }

    public static function getExtendedTypes(): iterable
    {
        return [CartItemType::class];
    }

    private function validatePrecision(mixed $quantity, ExecutionContextInterface $context, FormInterface $form, OrderItemInterface $item): void
    {
        if (!is_int($quantity) && !is_float($quantity)) {
            return;
        }

        $unitDefinition = $form->has('unitDefinition') ? $form->get('unitDefinition')->getData() : null;

        if (!$unitDefinition instanceof ProductUnitDefinitionInterface && $item->hasUnitDefinition()) {
            $unitDefinition = $item->getUnitDefinition();
        }

        $precision = $unitDefinition instanceof ProductUnitDefinitionInterface ? max(0, $unitDefinition->getPrecision()) : 0;
        $quantity = (float) $quantity;

        if (abs(round($quantity, $precision) - $quantity) < 10 ** -($precision + 6)) {
            return;
        }

        $context
            ->buildViolation(0 === $precision ? 'coreshop.cart_item.quantity.integer' : 'coreshop.cart_item.quantity.precision')
            ->setParameter('{{ precision }}', (string) $precision)
            ->addViolation()
        ;
    }
}
