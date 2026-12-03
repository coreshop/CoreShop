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

namespace CoreShop\Bundle\FrontendBundle\DependencyInjection;

use CoreShop\Bundle\FrontendBundle\Controller\CartController;
use CoreShop\Bundle\FrontendBundle\Controller\CategoryController;
use CoreShop\Bundle\FrontendBundle\Controller\CheckoutController;
use CoreShop\Bundle\FrontendBundle\Controller\CurrencyController;
use CoreShop\Bundle\FrontendBundle\Controller\CustomerController;
use CoreShop\Bundle\FrontendBundle\Controller\IndexController;
use CoreShop\Bundle\FrontendBundle\Controller\MailController;
use CoreShop\Bundle\FrontendBundle\Controller\OrderController;
use CoreShop\Bundle\FrontendBundle\Controller\ProductController;
use CoreShop\Bundle\FrontendBundle\Controller\QuoteController;
use CoreShop\Bundle\FrontendBundle\Controller\RegisterController;
use CoreShop\Bundle\FrontendBundle\Controller\SearchController;
use CoreShop\Bundle\FrontendBundle\Controller\SecurityController;
use CoreShop\Bundle\PayumBundle\Controller\PaymentController;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('core_shop_frontend');
        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->scalarNode('view_suffix')->defaultValue('twig')->end()
                ->scalarNode('view_bundle')->setDeprecated('coreshop_frontend', '4.1', 'Use view_prefix instead')->defaultValue('@CoreShopFrontend')->end()
                ->scalarNode('view_prefix')->defaultValue('@CoreShopFrontend')->end()
            ->end()
        ;

        $this->addCategorySection($rootNode);
        $this->addFullPageCacheSection($rootNode);
        $this->addControllerSection($rootNode);
        $this->addPimcoreResourcesSection($rootNode);

        return $treeBuilder;
    }

    /**
     * Pages of Pimcore's full page cache must never depend on the visitor: see FullPageCacheExclusionListener.
     */
    private function addFullPageCacheSection(ArrayNodeDefinition $node): void
    {
        $node->children()
            ->arrayNode('full_page_cache')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('excluded_routes')
                        ->info('Routes (names, * as wildcard) whose pages show the visitor\'s state: never stored in the full page cache.')
                        ->scalarPrototype()->end()
                        ->defaultValue([
                            'coreshop_login',
                            'coreshop_login_check',
                            'coreshop_logout',
                            'coreshop_register',
                            'coreshop_customer_*',
                            'coreshop_cart_*',
                            'coreshop_partial_*',
                            'coreshop_checkout*',
                            'coreshop_wishlist_*',
                            'coreshop_quote_*',
                            'coreshop_order_*',
                            'coreshop_payment*',
                            'coreshop_switch_currency',
                            'payum_*',
                        ])
                    ->end()
                    ->arrayNode('excluded_cookies')
                        ->info('Cookies (names, * as wildcard) that hold the visitor\'s state: a request with one is neither served from nor stored into the full page cache.')
                        ->scalarPrototype()->end()
                        ->defaultValue([
                            'APP_CORESHOP_REMEMBER_ME',
                            'REMEMBERME',
                            '_currency_*',
                            '_store_id',
                        ])
                    ->end()
                ->end()
            ->end()
        ->end()
        ;
    }

    private function addCategorySection(ArrayNodeDefinition $node): void
    {
        $node->children()
            ->arrayNode('category')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('valid_sort_options')
                        ->defaultValue(['name'])
                        ->scalarPrototype()->end()
                    ->end()
                    ->scalarNode('default_sort_name')->defaultValue('name')->end()
                    ->scalarNode('default_sort_direction')
                        ->defaultValue('asc')
                        ->validate()
                            ->ifNotInArray(['asc', 'desc'])
                            ->thenInvalid('Supported values are asc, desc.')
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    private function addControllerSection(ArrayNodeDefinition $node): void
    {
        $node->children()
            ->arrayNode('controllers')
                ->addDefaultsIfNotSet()
                ->children()
                    ->scalarNode('index')->defaultValue(IndexController::class)->end()
                    ->scalarNode('register')->defaultValue(RegisterController::class)->end()
                    ->scalarNode('customer')->defaultValue(CustomerController::class)->end()
                    ->scalarNode('currency')->defaultValue(CurrencyController::class)->end()
                    ->scalarNode('search')->defaultValue(SearchController::class)->end()
                    ->scalarNode('cart')->defaultValue(CartController::class)->end()
                    ->scalarNode('checkout')->defaultValue(CheckoutController::class)->end()
                    ->scalarNode('order')->defaultValue(OrderController::class)->end()
                    ->scalarNode('category')->defaultValue(CategoryController::class)->end()
                    ->scalarNode('product')->defaultValue(ProductController::class)->end()
                    ->scalarNode('quote')->defaultValue(QuoteController::class)->end()
                    ->scalarNode('security')->defaultValue(SecurityController::class)->end()
                    ->scalarNode('payment')->defaultValue(PaymentController::class)->end()
                    ->scalarNode('mail')->defaultValue(MailController::class)->end()
                ->end()
            ->end()
        ;
    }

    private function addPimcoreResourcesSection(ArrayNodeDefinition $node): void
    {
        $node->children()
            ->arrayNode('pimcore_admin')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('install')
                        ->addDefaultsIfNotSet()
                        ->children()
                            ->arrayNode('documents')
                                ->treatNullLike([])
                                ->scalarPrototype()->end()
                                ->defaultValue(['@CoreShopFrontendBundle/Resources/install/pimcore/documents.yml'])
                            ->end()
                            ->arrayNode('image_thumbnails')
                                ->treatNullLike([])
                                ->scalarPrototype()->end()
                                ->defaultValue(['@CoreShopFrontendBundle/Resources/install/pimcore/image-thumbnails.yml'])
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ->end()
        ;
    }
}
