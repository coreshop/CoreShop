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
 * The Studio panels the steps open by name ("CoreShop countries panel" is the panel "countries"):
 * where the main navigation leads to it and the id of the widget it opens. Every bundle registers its
 * own panels in its Behat configuration:
 *
 *     core_shop_test:
 *         studio:
 *             panels:
 *                 tickets:
 *                     path: [CoreShop, Ticketing, Tickets]   # the English labels of the navigation entries
 *                     widget: coreshop-ticketing-tickets     # the widget id (test id widget-content-<id>)
 *                     permission: coreshop_permission_ticket # optional, the Studio permission it needs
 *                     group: ticketing                       # optional, for steps about all panels of a group
 */
interface PanelRegistryInterface
{
    public function has(string $panel): bool;

    /**
     * @return array{path: list<string>, widget: string, permission: ?string, group: string}
     */
    public function get(string $panel): array;

    /**
     * @return list<string> the names of all panels, or of the panels of a group
     */
    public function getNames(?string $group = null): array;
}
