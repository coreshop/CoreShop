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

namespace CoreShop\Bundle\IndexBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Filters had the order key "o_id" by default, which the storefront never applied: the category page
 * split the sort name at every underscore ("o_id_asc" -> "o" / "id") and fell back to the name. Now
 * that order keys with underscores work, the old default would suddenly order those categories by
 * id. New filters default to "name"; this migration moves the existing ones with "o_id" to "name",
 * so their storefront order stays what it was.
 */
final class Version20261129100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change the order key of filters from the former default "o_id" to "name" (the order the storefront applied).';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('coreshop_filter')) {
            $this->write('nothing to do, the table coreshop_filter does not exist');

            return;
        }

        $this->addSql('UPDATE coreshop_filter SET orderKey = \'name\' WHERE orderKey = \'o_id\'');
    }

    public function down(Schema $schema): void
    {
        // Not reversible: the filters that had "name" before cannot be told apart.
        $this->write('the order key "name" of the migrated filters is kept');
    }
}
