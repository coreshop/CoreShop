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

namespace CoreShop\Bundle\StudioFormBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Option `studio_default`: the value a schema form shows for a field without a value (a new rule action, a new
 * entity), Ant Design's `initialValue` of the field. It is a view var, so the schema carries it as
 * `extra.studio_default`. Combine it with `empty_data` (same value), so that saving without touching the field stores
 * the default as well.
 */
final class StudioDefaultValueExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('studio_default', null);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if (null !== $options['studio_default']) {
            $view->vars['studio_default'] = $options['studio_default'];
        }
    }
}
