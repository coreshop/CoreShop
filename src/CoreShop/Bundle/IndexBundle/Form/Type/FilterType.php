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

namespace CoreShop\Bundle\IndexBundle\Form\Type;

use CoreShop\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\NotBlank;

class FilterType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('orderKey', TextType::class, [
                'label' => 'coreshop_filters_order_key',
            ])
            ->add('orderDirection', ChoiceType::class, [
                'label' => 'coreshop_filters_order_direction',
                'choices' => [
                    'ASC' => 'asc',
                    'DESC' => 'desc',
                ],
                'required' => true,
                'constraints' => [
                    new NotBlank(groups: $this->validationGroups),
                ],
            ])
            ->add('preConditions', FilterPreConditionCollectionType::class)
            ->add('conditions', FilterUserConditionCollectionType::class)
            ->add('resultsPerPage', IntegerType::class, [
                'label' => 'coreshop_filters_results_per_page',
            ])
            ->add('index', IndexChoiceType::class, [
                'label' => 'coreshop_filters_index',
            ])
        ;

        // Filters used to default to "ASC": accept the direction in any case, the choices are lowercase.
        $builder->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
            $data = $event->getData();

            if (is_array($data) && is_string($data['orderDirection'] ?? null)) {
                $data['orderDirection'] = strtolower($data['orderDirection']);
                $event->setData($data);
            }
        });
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_filter';
    }
}
