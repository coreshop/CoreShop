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

namespace CoreShop\Behat\Context\Cli;

use Behat\Behat\Context\Context;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Webmozart\Assert\Assert;

/**
 * Runs the "up" of one Doctrine migration against the data of the scenario, the way
 * `doctrine:migrations:execute --up` does, without touching the migration metadata of the test
 * database (the migration is already marked as executed there).
 */
final class MigrationContext implements Context
{
    public function __construct(
        private Connection $connection,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[When('/^the migration "([^"]+)" runs$/')]
    public function theMigrationRuns(string $class): void
    {
        Assert::classExists($class);
        Assert::subclassOf($class, AbstractMigration::class);

        /** @var AbstractMigration $migration */
        $migration = new $class($this->connection, new NullLogger());
        $schema = $this->connection->createSchemaManager()->introspectSchema();

        $migration->preUp($schema);
        $migration->up($schema);

        foreach ($migration->getSql() as $query) {
            $this->connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }

        $migration->postUp($schema);

        // the entities of the scenario are read again from the database
        $this->entityManager->clear();
    }
}
