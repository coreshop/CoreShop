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
 * The repositories of the resources the steps address by name ("country", "tax rule group", "ticket"):
 * the generic DB assertions ({@see \CoreShop\Bundle\TestBundle\Context\Domain\ResourceDataContext}) and the
 * Studio API requests ({@see \CoreShop\Bundle\TestBundle\Context\Ui\Studio\StudioApiContext}) find entries
 * through them. Every bundle contributes its resources in its Behat configuration:
 *
 *     core_shop_test:
 *         resources:
 *             ticket: coreshop.repository.ticket
 */
interface ResourceRegistryInterface
{
    public function has(string $resource): bool;

    /**
     * A repository with `findAll()` (Doctrine `ObjectRepository`, CoreShop's Pimcore repositories).
     */
    public function get(string $resource): object;

    /**
     * @return list<string>
     */
    public function getNames(): array;
}
