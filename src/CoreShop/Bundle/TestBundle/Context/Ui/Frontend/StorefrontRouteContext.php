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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use Symfony\Component\Routing\RouterInterface;

/**
 * Keeps the route outline of the storefront complete: every storefront route of the routing
 * has to be listed, either in the `route` column of an example of the feature's scenario
 * outlines (it is opened and checked) or in the table of routes that are no pages (actions,
 * fragments, payment endpoints), with the reason. A new route fails the check until it is
 * added to one of them.
 *
 * Which routes are storefront routes is configured per set of routes (`core_shop_test.storefront.route_checks`):
 * the names matching one of the `include` patterns (regular expressions), except those matching an
 * `exclude` pattern and those whose path starts with one of the `exclude_paths`. CoreShop's set
 * `default`: the routes named `coreshop_*` whose path is not one of the administration (`/{backend}`,
 * `/admin`, `/pimcore-studio`); Payum's own routes (`payum_*`) are gateway endpoints and not part of it.
 * A bundle registers a set for its own routes and checks it with
 * `every storefront route of the "<set>" routes should be opened by the examples of this feature, except:`.
 */
final class StorefrontRouteContext implements Context
{
    use FeatureExamplesTrait;

    private ?FeatureNode $feature = null;

    /**
     * @param array<string, array{include: list<string>, exclude?: list<string>, exclude_paths?: list<string>}> $routeChecks
     */
    public function __construct(
        private RouterInterface $router,
        private array $routeChecks = [],
    ) {
    }

    #[BeforeScenario]
    public function rememberFeature(BeforeScenarioScope $scope): void
    {
        $this->feature = $scope->getFeature();
    }

    /**
     * The table has the columns `route` and `reason`.
     */
    #[Then('/^every storefront route should be opened by the examples of this feature, except:$/')]
    public function everyStorefrontRouteShouldBeCovered(TableNode $table): void
    {
        $this->everyStorefrontRouteOfTheSetShouldBeCovered('"default"', $table);
    }

    /**
     * The same for the routes of a set of `core_shop_test.storefront.route_checks`.
     */
    #[Then('/^every storefront route of the ("[^"]+") routes should be opened by the examples of this feature, except:$/')]
    public function everyStorefrontRouteOfTheSetShouldBeCovered(string $set, TableNode $table): void
    {
        $routes = $this->storefrontRoutes(trim($set, '"'));
        $opened = $this->routesOfTheExamples();
        $excepted = array_column($table->getColumnsHash(), 'route');

        $problems = [];

        foreach (array_diff($routes, $opened, $excepted) as $route) {
            $problems[] = sprintf('- %s (%s) is neither opened by an example nor excepted', $route, $this->router->getRouteCollection()->get($route)?->getPath());
        }

        foreach (array_diff(array_merge($opened, $excepted), $routes) as $route) {
            $problems[] = sprintf('- %s is listed, but is no storefront route (any more)', $route);
        }

        foreach (array_intersect($opened, $excepted) as $route) {
            $problems[] = sprintf('- %s is opened by an example and excepted at the same time', $route);
        }

        foreach ($table->getColumnsHash() as $row) {
            if ('' === trim((string) ($row['reason'] ?? ''))) {
                $problems[] = sprintf('- %s is excepted without a reason', $row['route']);
            }
        }

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf(
                "The storefront routes and the route outline do not match:\n%s\nAdd new routes to the examples (with fixtures) or, when they are no pages, to the exceptions.",
                implode("\n", array_unique($problems)),
            ));
        }
    }

    /**
     * @return list<string>
     */
    private function storefrontRoutes(string $set): array
    {
        if (!isset($this->routeChecks[$set])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown set of storefront routes "%s", known sets are: %s. Register it as core_shop_test.storefront.route_checks.',
                $set,
                implode(', ', array_keys($this->routeChecks)),
            ));
        }

        $check = $this->routeChecks[$set];
        $matches = static function (string $name, array $patterns): bool {
            foreach ($patterns as $pattern) {
                if (1 === preg_match($pattern, $name)) {
                    return true;
                }
            }

            return false;
        };

        $routes = [];

        foreach ($this->router->getRouteCollection()->all() as $name => $route) {
            if (!$matches($name, $check['include']) || $matches($name, $check['exclude'] ?? [])) {
                continue;
            }

            foreach ($check['exclude_paths'] ?? [] as $prefix) {
                if (str_starts_with($route->getPath(), $prefix)) {
                    continue 2;
                }
            }

            $routes[] = $name;
        }

        sort($routes);

        return $routes;
    }

    /**
     * Routes in the `route` column of every `Examples:` table of the feature file (`@wip` ones
     * included, see {@see FeatureExamplesTrait}).
     *
     * @return list<string>
     */
    private function routesOfTheExamples(): array
    {
        $routes = [];

        foreach ($this->rowsOfTheExamples($this->feature?->getFile()) as $row) {
            $route = (string) ($row['route'] ?? '');

            // `link of product` opens the slug of an object, no route of the router.
            if ('' !== $route && !str_starts_with($route, 'link of')) {
                $routes[] = $route;
            }
        }

        return array_values(array_unique($routes));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StorefrontRouteContext::class, 'CoreShop\Behat\Context\Ui\Frontend\StorefrontRouteContext');
