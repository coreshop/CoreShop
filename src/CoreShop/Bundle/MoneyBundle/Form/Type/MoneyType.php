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

namespace CoreShop\Bundle\MoneyBundle\Form\Type;

use CoreShop\Bundle\MoneyBundle\Form\Transformer\MoneyToIntegerTransformer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * An amount of money, stored as an integer in the smallest unit of the currency (383.12 is 38312
 * with the default decimal factor of 100).
 *
 * What gets submitted depends on the option "minor_units":
 * - false: the decimal amount (383.12), the form multiplies it by the decimal factor.
 * - true: the amount in the smallest unit (38312), the same that is stored and that the API
 *   delivers, the form takes it over as it is.
 *
 * Pimcore Studio works with the smallest unit everywhere (its money input converts for display
 * only), so the option defaults to true for requests to the Studio API and to false otherwise.
 */
class MoneyType extends AbstractType
{
    public function __construct(
        protected int $decimalFactor,
        protected ?RequestStack $requestStack = null,
        protected ?string $studioApiPrefix = null,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(
            new MoneyToIntegerTransformer($options['minor_units'] ? 1 : $this->decimalFactor),
        );
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        // Tells the Studio money input (form schema) which amount the form expects.
        $view->vars['minor_units'] = $options['minor_units'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'grouping' => false,
            'minor_units' => fn (Options $options): bool => $this->isStudioApiRequest(),
        ]);
        $resolver->setAllowedTypes('minor_units', 'bool');
    }

    public function getParent(): string
    {
        return NumberType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'coreshop_money';
    }

    private function isStudioApiRequest(): bool
    {
        if (null === $this->studioApiPrefix || '' === $this->studioApiPrefix) {
            return false;
        }

        $request = $this->requestStack?->getMainRequest();

        if (null === $request) {
            return false;
        }

        $path = $request->getPathInfo();
        $prefix = rtrim($this->studioApiPrefix, '/');

        return $path === $prefix || str_starts_with($path, $prefix . '/');
    }
}
