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

/**
 * Registries of types of the code (rule conditions and actions, filter conditions, ...) that
 * data-driven features have to cover with one example each: the completeness checks compare the
 * `Examples:` tables of a feature with them. Every bundle registers its own; the types are read from
 * container parameters (the type => type maps of tagged services that CoreShop's bundles build):
 *
 *     core_shop_test:
 *         type_registries:
 *             ticket rule:
 *                 kinds:
 *                     condition: coreshop.ticket_rule.conditions   # parameter name
 *                     action: { parameter: coreshop.ticket_rule.actions, label: 'ticket action' }
 *                 kind_column: kind   # default
 *                 type_column: type   # default
 */
interface TypeRegistryInterface
{
    public function has(string $registry): bool;

    /**
     * @return list<string>
     */
    public function getNames(): array;

    /**
     * @return array{kind_column: string, type_column: string, kinds: array<string, array{label: string, types: list<string>}>}
     */
    public function get(string $registry): array;

    /**
     * Compares the rows of example tables (column name => value) with the registry: one line per
     * registered type without an example and per example of a type that is not registered.
     *
     * @param list<array<string, string>> $rows
     *
     * @return list<string>
     */
    public function findCoverageProblems(string $registry, array $rows): array;
}
