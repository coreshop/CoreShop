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

namespace CoreShop\Bundle\TestBundle\DependencyInjection;

use CoreShop\Bundle\TestBundle\Registry\ResourceRegistry;
use CoreShop\Bundle\TestBundle\Registry\TypeRegistry;
use CoreShop\Bundle\TestBundle\Service\Studio\NullPublishService;
use CoreShop\Bundle\TestBundle\Service\Studio\SynchronousIndexingSubscriber;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\Reference;

class CoreShopTestExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yml');

        /** @var array<string, class-string> $bundles */
        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];
        $hasIndex = isset($bundles['PimcoreGenericDataIndexBundle']);

        if ($hasIndex) {
            $loader->load('services/studio_index.yaml');
        }

        $container->setParameter('coreshop_test.studio.panels', $config['studio']['panels']);
        $container->setParameter('coreshop_test.storefront.route_checks', $config['storefront']['route_checks']);
        $container->setParameter('coreshop_test.resource_references', $config['resource_references']);
        $container->setParameter('coreshop_test.mails.transports', array_values(array_unique($config['mails']['transports'])));

        $repositories = [];
        foreach ($config['resources'] as $name => $serviceId) {
            $repositories[(string) $name] = new Reference((string) $serviceId);
        }
        $container->getDefinition(ResourceRegistry::class)->setArgument(0, ServiceLocatorTagPass::register($container, $repositories));

        $types = [];
        foreach ($config['type_registries'] as $name => $registry) {
            $kinds = [];
            foreach ($registry['kinds'] as $kind => $kindConfig) {
                $kinds[(string) $kind] = ['label' => $kindConfig['label'], 'types' => '%' . $kindConfig['parameter'] . '%'];
            }
            $types[(string) $name] = ['kind_column' => $registry['kind_column'], 'type_column' => $registry['type_column'], 'kinds' => $kinds];
        }
        $container->getDefinition(TypeRegistry::class)->setArgument(0, $types);

        // CoreShop's Behat configuration switches it on for every app that imports it; apps without the Generic Data
        // Index (no Studio) have nothing to index.
        if ($config['studio']['synchronous_indexing'] && $hasIndex) {
            $container->setDefinition(SynchronousIndexingSubscriber::class, (new Definition(SynchronousIndexingSubscriber::class))
                ->setArguments([
                    new Reference('Pimcore\Bundle\GenericDataIndexBundle\Service\SearchIndex\IndexQueue\SynchronousProcessingServiceInterface'),
                    '%pimcore_studio_ui.url_path%',
                ])
                ->addTag('kernel.event_subscriber'));
        }

        if ($config['studio']['drop_mercure_updates']) {
            $container->setDefinition(NullPublishService::class, (new Definition(NullPublishService::class))
                ->setDecoratedService('Pimcore\Bundle\StudioBackendBundle\Mercure\Service\PublishServiceInterface', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
                ->setArguments([new Reference('.inner')]));
        }
    }
}
