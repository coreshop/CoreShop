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

namespace CoreShop\Bundle\MoneyBundle\DependencyInjection;

use CoreShop\Bundle\MoneyBundle\Form\Type\MoneyType;
use CoreShop\Bundle\PimcoreBundle\DependencyInjection\Extension\AbstractPimcoreExtension;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class CoreShopMoneyExtension extends AbstractPimcoreExtension implements PrependExtensionInterface
{
    public function prepend(ContainerBuilder $container): void
    {
        $bundles = $container->getParameter('kernel.bundles');

        if (array_key_exists('PimcoreStudioBackendBundle', $bundles)) {
            $container->prependExtensionConfig('pimcore_studio_backend', [
                'data_object_data_adapter_mapping' => [
                    'CoreShop\\Bundle\\MoneyBundle\\StudioBackend\\DataAdapter\\MoneyAdapter' => [
                        'coreShopMoney',
                    ],
                ],
            ]);
        }
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $configs = $this->processConfiguration($this->getConfiguration([], $container), $configs);

        if (!$container->hasParameter('coreshop.currency.decimal_factor')) {
            $container->setParameter('coreshop.currency.decimal_factor', 100);
        }

        if (!$container->hasParameter('coreshop.currency.decimal_precision')) {
            $container->setParameter('coreshop.currency.decimal_precision', 2);
        }

        $bundles = $container->getParameter('kernel.bundles');

        if (array_key_exists('PimcoreDataHubBundle', $bundles)) {
            $loader->load('services/data_hub.yml');
        }

        if (array_key_exists('PimcoreStudioUiBundle', $bundles)) {
            $loader->load('services/studio.yml');
        }

        $loader->load('services.yml');

        if (array_key_exists('PimcoreStudioBackendBundle', $bundles)) {
            // Requests to the Studio API submit money in the smallest unit, see MoneyType.
            $container->getDefinition(MoneyType::class)->setArgument(2, '%pimcore_studio_backend.url_prefix%');
        }
    }
}
