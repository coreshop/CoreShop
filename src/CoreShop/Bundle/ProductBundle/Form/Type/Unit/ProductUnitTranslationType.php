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

namespace CoreShop\Bundle\ProductBundle\Form\Type\Unit;

use CoreShop\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

final class ProductUnitTranslationType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullLabel', TextType::class, [
                'label' => 'coreshop_product_unit_full_label',
            ])
            ->add('fullPluralLabel', TextType::class, [
                'label' => 'coreshop_product_unit_full_plural_label',
            ])
            ->add('shortLabel', TextType::class, [
                'label' => 'coreshop_product_unit_short_label',
            ])
            ->add('shortPluralLabel', TextType::class, [
                'label' => 'coreshop_product_unit_short_plural_label',
            ])
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_product_unit_translation';
    }
}
