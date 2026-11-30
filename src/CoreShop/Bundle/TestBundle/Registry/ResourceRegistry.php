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

namespace CoreShop\Bundle\TestBundle\Registry;

use Psr\Container\ContainerInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;

final class ResourceRegistry implements ResourceRegistryInterface
{
    /**
     * @param ServiceProviderInterface<object>|array<string, object> $repositories resource name => repository
     *                                                                            (a service locator built from
     *                                                                            the `core_shop_test.resources` config)
     */
    public function __construct(
        private ServiceProviderInterface|array $repositories,
    ) {
    }

    /**
     * @param ResourceRegistryInterface|ServiceProviderInterface<object>|array<string, object> $repositories
     */
    public static function create(ResourceRegistryInterface|ServiceProviderInterface|array $repositories): ResourceRegistryInterface
    {
        return $repositories instanceof ResourceRegistryInterface ? $repositories : new self($repositories);
    }

    public function has(string $resource): bool
    {
        return $this->repositories instanceof ContainerInterface ? $this->repositories->has($resource) : isset($this->repositories[$resource]);
    }

    public function get(string $resource): object
    {
        if (!$this->has($resource)) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown resource "%s", known resources are: %s. Register it as core_shop_test.resources.',
                $resource,
                implode(', ', $this->getNames()),
            ));
        }

        return $this->repositories instanceof ContainerInterface ? $this->repositories->get($resource) : $this->repositories[$resource];
    }

    public function getNames(): array
    {
        return array_map('strval', array_keys($this->repositories instanceof ServiceProviderInterface ? $this->repositories->getProvidedServices() : $this->repositories));
    }
}
