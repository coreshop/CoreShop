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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Knp\Menu\ItemInterface;
use Knp\Menu\Provider\MenuProviderInterface;
use Webmozart\Assert\Assert;

final class MenuContext implements Context
{
    public function __construct(
        private MenuProviderInterface $menuProvider,
    ) {
    }

    #[Then('/^the menu "([^"]+)" should have a child with ID "([^"]+)"$/')]
    public function menuHasAChild(string $menu, string $childId): void
    {
        Assert::isInstanceOf($this->menuProvider->get($menu)->getChild($childId), ItemInterface::class);
    }

    /**
     * Every entry of the menu that opens something (at any depth; groups only hold entries) carries a `permission`
     * attribute, which the menu guard checks for the user of Pimcore Studio, except the listed ones (column `id`): an
     * entry without one is shown to every user.
     */
    #[Then('/^every entry of the menu "([^"]+)" should require a permission except:$/')]
    public function everyEntryShouldRequireAPermissionExcept(string $menu, TableNode $table): void
    {
        $exceptions = array_map(static fn (array $row): string => trim($row['id']), $table->getColumnsHash());
        $withoutPermission = [];
        $collect = static function (ItemInterface $item) use (&$collect, &$withoutPermission, $exceptions): void {
            foreach ($item->getChildren() as $child) {
                if (!$child->hasChildren() && !$child->getAttribute('permission') && !in_array($child->getName(), $exceptions, true)) {
                    $withoutPermission[] = $child->getName();
                }

                $collect($child);
            }
        };

        $collect($this->menuProvider->get($menu));

        Assert::isEmpty($withoutPermission, sprintf('These entries of the menu "%s" require no permission: %s', $menu, implode(', ', $withoutPermission)));
    }

    #[Then('/^the menu "([^"]+)" child with id "([^"]+)" should have a child with ID "([^"]+)"$/')]
    public function menuChildHasAChild(string $menu, string $parentId, string $childId): void
    {
        $this->menuHasAChild($menu, $parentId);

        Assert::isInstanceOf($this->menuProvider->get($menu)->getChild($parentId)->getChild($childId), ItemInterface::class);
    }
}
