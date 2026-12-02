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

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * The registries of the testing kit. Every bundle adds its entries in the Behat configuration it imports
 * into the test environment; the blocks of all bundles are merged. Docs: docs/03_Development/16_Testing_Kit.
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('core_shop_test');
        /** @var ArrayNodeDefinition $root */
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->arrayNode('resources')
                    ->info('Resource name as the steps write it ("tax rule group") => id of its repository service.')
                    ->useAttributeAsKey('name')
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('resource_references')
                    ->info('Key of a stored configuration that holds ids ("countries") => resource name the ids belong to.')
                    ->useAttributeAsKey('name')
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('type_registries')
                    ->info('Registries of types that data-driven features cover with one example each.')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('kind_column')->defaultValue('kind')->end()
                            ->scalarNode('type_column')->defaultValue('type')->end()
                            ->arrayNode('kinds')
                                ->info('Value of the kind column => container parameter with the types (type => anything).')
                                ->isRequired()
                                ->requiresAtLeastOneElement()
                                ->useAttributeAsKey('name')
                                ->arrayPrototype()
                                    ->beforeNormalization()
                                        ->ifString()
                                        ->then(static fn (string $parameter): array => ['parameter' => $parameter])
                                    ->end()
                                    ->children()
                                        ->scalarNode('parameter')->isRequired()->cannotBeEmpty()->end()
                                        ->scalarNode('label')->defaultNull()->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('studio')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('synchronous_indexing')
                            ->info('Index data objects synchronously in Studio requests of the test web server (only with the Generic Data Index bundle).')
                            ->defaultFalse()
                        ->end()
                        ->booleanNode('drop_mercure_updates')
                            ->info('Drop the Mercure updates of the Studio backend (test environments without a Mercure hub).')
                            ->defaultFalse()
                        ->end()
                        ->arrayNode('panels')
                            ->info('Panel name as the steps write it ("tax rule groups") => where the navigation leads to it and its widget.')
                            ->useAttributeAsKey('name')
                            ->arrayPrototype()
                                ->children()
                                    ->arrayNode('path')
                                        ->info('English labels of the main navigation entries, from the top: [CoreShop, Localization, Countries].')
                                        ->isRequired()
                                        ->requiresAtLeastOneElement()
                                        ->scalarPrototype()->end()
                                    ->end()
                                    ->scalarNode('widget')->info('Widget id (test id widget-content-<id>).')->isRequired()->cannotBeEmpty()->end()
                                    ->scalarNode('permission')->info('Studio permission the panel needs.')->defaultNull()->end()
                                    ->scalarNode('group')->info('Group for steps about all panels of a group (default: "default").')->defaultValue('default')->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('mails')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('transports')
                            ->info('Messenger transports whose queued messages the mail steps handle first, like a worker (mails sent by asynchronous handlers).')
                            ->scalarPrototype()->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('storefront')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('route_checks')
                            ->info('Sets of storefront routes for the route-completeness check; the set "default" is used by the step without a set.')
                            ->useAttributeAsKey('name')
                            ->arrayPrototype()
                                ->children()
                                    ->arrayNode('include')->info('Regular expressions on route names.')->isRequired()->requiresAtLeastOneElement()->scalarPrototype()->end()->end()
                                    ->arrayNode('exclude')->info('Regular expressions on route names.')->scalarPrototype()->end()->end()
                                    ->arrayNode('exclude_paths')->info('Path prefixes of routes that are no storefront pages.')->scalarPrototype()->end()->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
