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

namespace CoreShop\Bundle\TestBundle\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Pimcore\Model\DataObject;
use Pimcore\Model\User;
use Pimcore\Tool\Authentication;

/**
 * Pimcore users and roles for Studio scenarios that are not about an administrator: permissions,
 * roles, workspaces, the language of the UI. Users and roles are not purged between scenarios; every step
 * resets what it is about, so a name can be used again in the next scenario.
 *
 * Every user gets the password {@see self::PASSWORD}, the login step of
 * {@see \CoreShop\Bundle\TestBundle\Context\Ui\Studio\LoginContext} uses it.
 */
final class StudioUserContext implements Context
{
    use StepArgumentTrait;

    public const PASSWORD = 'behat-studio-user';

    #[Given('/^there is a Pimcore Studio user ("[^"]+")$/')]
    public function thereIsAUser(string $name): void
    {
        $this->thereIsAUserWithThePermissions($name, '""');
    }

    /**
     * Permissions are the keys Pimcore stores (`coreshop_permission_country`, `objects`), separated
     * by ", ". The user is no administrator, has no roles and uses English.
     */
    #[Given('/^there is a Pimcore Studio user ("[^"]+") with the permissions? ("[^"]*")$/')]
    public function thereIsAUserWithThePermissions(string $name, string $permissions): void
    {
        $name = $this->unquote($name);
        $user = User::getByName($name);

        if (!$user instanceof User) {
            $user = User::create([
                'parentId' => 0,
                'name' => $name,
            ]);
        }

        $user
            ->setPassword(Authentication::getPasswordHash($name, self::PASSWORD))
            ->setAdmin(false)
            ->setActive(true)
            ->setLanguage('en')
            ->setCloseWarning(false)
            ->setAllowDirtyClose(false)
            ->setPermissions($this->parseList($permissions))
            ->setRoles([])
            ->setWorkspacesObject([])
            ->setWorkspacesAsset([])
            ->setWorkspacesDocument([])
            ->save()
        ;
    }

    /**
     * A workspace for data objects: the Pimcore element permissions (`list, view, save, publish,
     * create, delete, …`) of the user for the folder or object at the path and everything below it.
     * Pimcore asks them only of users who also have the permission "objects".
     */
    #[Given('/^the Pimcore Studio user ("[^"]+") may ("[^"]+") the data objects in ("[^"]+")$/')]
    public function theUserMayTheDataObjectsIn(string $name, string $permissions, string $path): void
    {
        $user = $this->getUser($name);
        $path = $this->unquote($path);
        $element = DataObject::getByPath($path);

        if (!$element instanceof DataObject\AbstractObject) {
            throw new \RuntimeException(sprintf('There is no data object "%s".', $path));
        }

        $workspace = new User\Workspace\DataObject();
        $workspace
            ->setCid((int) $element->getId())
            ->setCpath($element->getRealFullPath())
            ->setUserId((int) $user->getId())
        ;

        foreach ($this->parseList($permissions) as $permission) {
            $setter = 'set' . ucfirst($permission);

            if (!method_exists($workspace, $setter)) {
                throw new \RuntimeException(sprintf('Unknown permission "%s" of a workspace.', $permission));
            }

            $workspace->$setter(true);
        }

        $workspaces = array_filter(
            $user->getWorkspacesObject(),
            static fn (User\Workspace\DataObject $existing): bool => $existing->getCpath() !== $workspace->getCpath(),
        );
        $workspaces[] = $workspace;

        $user->setWorkspacesObject(array_values($workspaces))->save();
    }

    /**
     * Changes the permissions of an existing user, e.g. while he is logged in.
     */
    #[Given('/^the Pimcore Studio user ("[^"]+") no longer has the permission ("[^"]+")$/')]
    public function theUserNoLongerHasThePermission(string $name, string $permission): void
    {
        $user = $this->getUser($name);
        $permission = $this->unquote($permission);

        $user->setPermissions(array_values(array_diff($user->getPermissions(), [$permission])))->save();
    }

    #[Given('/^there is a Pimcore Studio role ("[^"]+") with the permissions? ("[^"]*")$/')]
    public function thereIsARoleWithThePermissions(string $name, string $permissions): void
    {
        $name = $this->unquote($name);
        $role = User\Role::getByName($name);

        if (!$role instanceof User\Role) {
            $role = User\Role::create([
                'parentId' => 0,
                'name' => $name,
            ]);
        }

        $role
            ->setPermissions($this->parseList($permissions))
            ->save()
        ;
    }

    #[Given('/^the Pimcore Studio user ("[^"]+") has the roles? ("[^"]+")$/')]
    public function theUserHasTheRoles(string $name, string $roles): void
    {
        $ids = [];

        foreach ($this->parseList($roles) as $roleName) {
            $role = User\Role::getByName($roleName);

            if (!$role instanceof User\Role) {
                throw new \RuntimeException(sprintf('There is no Pimcore Studio role "%s".', $roleName));
            }

            $ids[] = $role->getId();
        }

        $this->getUser($name)->setRoles($ids)->save();
    }

    #[Given('/^the Pimcore Studio user ("[^"]+") uses the language ("[^"]+")$/')]
    public function theUserUsesTheLanguage(string $name, string $language): void
    {
        $this->getUser($name)->setLanguage($this->unquote($language))->save();
    }

    #[Given('/^the Pimcore Studio user ("[^"]+") is an administrator$/')]
    public function theUserIsAnAdministrator(string $name): void
    {
        $this->getUser($name)->setAdmin(true)->save();
    }

    private function getUser(string $name): User
    {
        $name = $this->unquote($name);
        $user = User::getByName($name);

        if (!$user instanceof User) {
            throw new \RuntimeException(sprintf('There is no Pimcore Studio user "%s".', $name));
        }

        return $user;
    }

    /**
     * @return list<string>
     */
    private function parseList(string $list): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $this->unquote($list))),
            static fn (string $entry): bool => '' !== $entry,
        ));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioUserContext::class, 'CoreShop\Behat\Context\Setup\StudioUserContext');
