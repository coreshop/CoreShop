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

use CoreShop\Bundle\AddressBundle\Form\Type\CountryChoiceType;
use CoreShop\Bundle\StoreBundle\Form\Type\StoreType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;

final class StoreTypeExtension extends AbstractTypeExtension
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('baseCountry', CountryChoiceType::class, [
            'label' => 'coreshop_base_country',
        ]);
        $builder->add('useGrossPrice', CheckboxType::class, [
            'label' => 'coreshop_use_gross_prices',
        ]);
        $builder->add('countries', CountryChoiceType::class, [
            'label' => 'coreshop_countries',
            'multiple' => true,
            'active' => null,
        ]);
    }

    public static function getExtendedTypes(): iterable
    {
        return [StoreType::class];
    }
}
