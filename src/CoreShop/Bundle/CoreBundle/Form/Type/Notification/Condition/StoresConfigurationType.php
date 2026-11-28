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
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;

final class StoresConfigurationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // A list of store ids (StoresChecker). Studio renders it as a multiple store select
            // (block prefix "coreshop_store_choice" on a collection).
            ->add('stores', CollectionType::class, [
                'label' => 'coreshop_condition_stores',
                'entry_type' => IntegerType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'block_prefix' => 'coreshop_store_choice',
            ])
        ;
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_notification_condition_stores';
    }
}
