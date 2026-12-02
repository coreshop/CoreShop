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

namespace CoreShop\Bundle\FrontendBundle\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `coreshop_current_route_parameters()`: the path parameters of the route of the main request, for
 * links to the same page with other query parameters:
 * `pimcore_url(coreshop_current_route_parameters()|merge({'page': 2}))`.
 *
 * `pimcore_url()` regenerates the current route from the query parameters only, which fails for
 * routes with path parameters (`coreshop_category_list`: `/{name}~c{category}`). Dynamic routes
 * (the URL slugs of data objects) are no part of the route collection and get no parameters, so
 * their links stay exactly as `pimcore_url()` builds them.
 */
final class CurrentRouteExtension extends AbstractExtension
{
    public function __construct(
        private RequestStack $requestStack,
        private RouterInterface $router,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('coreshop_current_route_parameters', [$this, 'getCurrentRouteParameters']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCurrentRouteParameters(): array
    {
        $request = $this->requestStack->getMainRequest();
        $routeName = $request?->attributes->get('_route');

        if (!is_string($routeName)) {
            return [];
        }

        $route = $this->router->getRouteCollection()->get($routeName);

        if (null === $route) {
            return [];
        }

        $variables = $route->compile()->getPathVariables();
        $parameters = $request->attributes->get('_route_params', []);

        return array_intersect_key(is_array($parameters) ? $parameters : [], array_flip($variables));
    }
}
