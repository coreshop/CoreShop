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

final class TypeRegistry implements TypeRegistryInterface
{
    /**
     * @param array<string, array{kind_column?: string, type_column?: string, kinds: array<string, array{label?: ?string, types: array<array-key, mixed>}>}> $registries
     *                                                                                                                                                         (`core_shop_test.type_registries`, the types are the resolved parameters)
     */
    public function __construct(
        private array $registries = [],
    ) {
    }

    public function has(string $registry): bool
    {
        return isset($this->registries[$registry]);
    }

    public function getNames(): array
    {
        return array_map('strval', array_keys($this->registries));
    }

    public function get(string $registry): array
    {
        if (!isset($this->registries[$registry])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown type registry "%s", known registries are: %s. Register it as core_shop_test.type_registries.',
                $registry,
                implode(', ', $this->getNames()),
            ));
        }

        $definition = $this->registries[$registry];
        $kinds = [];

        foreach ($definition['kinds'] as $kind => $config) {
            // The parameters of CoreShop's registries map type => type (or type => class): the keys are the types.
            $kinds[$kind] = [
                'label' => $config['label'] ?? $kind,
                'types' => array_map('strval', array_keys($config['types'])),
            ];
        }

        return [
            'kind_column' => $definition['kind_column'] ?? 'kind',
            'type_column' => $definition['type_column'] ?? 'type',
            'kinds' => $kinds,
        ];
    }

    public function findCoverageProblems(string $registry, array $rows): array
    {
        $definition = $this->get($registry);
        $covered = array_fill_keys(array_keys($definition['kinds']), []);

        foreach ($rows as $row) {
            $kind = $row[$definition['kind_column']] ?? null;
            $type = $row[$definition['type_column']] ?? null;

            if (null !== $kind && null !== $type && isset($covered[$kind])) {
                $covered[$kind][] = $type;
            }
        }

        $problems = [];

        foreach ($definition['kinds'] as $kind => $config) {
            foreach (array_diff($config['types'], $covered[$kind]) as $type) {
                $problems[] = sprintf('- the %s "%s" has no example', $config['label'], $type);
            }

            foreach (array_diff($covered[$kind], $config['types']) as $type) {
                $problems[] = sprintf('- the %s "%s" of an example is not registered (any more)', $config['label'], $type);
            }
        }

        return array_values(array_unique($problems));
    }
}
