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

final class PanelRegistry implements PanelRegistryInterface
{
    /**
     * @param array<string, array{path: list<string>, widget: string, permission?: ?string, group?: string}> $panels
     *                                                                                                        (`core_shop_test.studio.panels`)
     */
    public function __construct(
        private array $panels = [],
    ) {
    }

    public function has(string $panel): bool
    {
        return isset($this->panels[$panel]);
    }

    public function get(string $panel): array
    {
        if (!isset($this->panels[$panel])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown panel "%s", known panels are: %s. Register it as core_shop_test.studio.panels.',
                $panel,
                implode(', ', array_keys($this->panels)),
            ));
        }

        $definition = $this->panels[$panel];

        return [
            'path' => $definition['path'],
            'widget' => $definition['widget'],
            'permission' => $definition['permission'] ?? null,
            'group' => $definition['group'] ?? 'default',
        ];
    }

    public function getNames(?string $group = null): array
    {
        $names = [];

        foreach (array_keys($this->panels) as $name) {
            if (null === $group || $this->get($name)['group'] === $group) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
