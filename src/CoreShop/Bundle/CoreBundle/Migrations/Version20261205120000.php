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

namespace CoreShop\Bundle\CoreBundle\Migrations;

use CoreShop\Component\Pimcore\DataObject\FieldCollectionDefinitionUpdate;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Pimcore;
use Pimcore\Model\DataObject\Fieldcollection;

/**
 * Adds convertedDiscountNet and convertedDiscountGross (the discount in the currency of the order) to the
 * price rule item fieldcollections. Idempotent: a field that exists already is not added again.
 *
 * Existing orders are not backfilled: their price rule items keep 0 there, and code reading the converted
 * discount (VoucherModifier) falls back to the conversion ratio of the order for them.
 */
final class Version20261205120000 extends AbstractMigration
{
    private const FIELDS = [
        'convertedDiscountNet' => 'coreshop.cart_price_rule_item.converted_discount_net',
        'convertedDiscountGross' => 'coreshop.cart_price_rule_item.converted_discount_gross',
    ];

    public function getDescription(): string
    {
        return 'Add convertedDiscountNet and convertedDiscountGross to the price rule item fieldcollections.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        foreach ($this->getFieldCollectionKeys() as $key) {
            if (null === Fieldcollection\Definition::getByKey($key)) {
                $this->write(sprintf('Fieldcollection %s does not exist, skipped', $key));

                continue;
            }

            $updater = new FieldCollectionDefinitionUpdate($key);
            $previousField = $updater->hasField('discountGross') ? 'discountGross' : null;
            $changed = false;

            foreach (self::FIELDS as $name => $title) {
                if (!$updater->hasField($name)) {
                    $fieldDefinition = $this->createFieldDefinition($name, $title);

                    if (null === $previousField) {
                        $updater->insertField($fieldDefinition);
                    } else {
                        $updater->insertFieldAfter($previousField, $fieldDefinition);
                    }

                    $changed = true;
                }

                $previousField = $name;
            }

            if ($changed) {
                $updater->save();
            }
        }
    }

    public function down(Schema $schema): void
    {
        foreach ($this->getFieldCollectionKeys() as $key) {
            if (null === Fieldcollection\Definition::getByKey($key)) {
                continue;
            }

            $updater = new FieldCollectionDefinitionUpdate($key);
            $changed = false;

            foreach (array_keys(self::FIELDS) as $name) {
                if ($updater->hasField($name)) {
                    $updater->removeField($name);
                    $changed = true;
                }
            }

            if ($changed) {
                $updater->save();
            }
        }
    }

    /**
     * @return list<string>
     */
    private function getFieldCollectionKeys(): array
    {
        $container = Pimcore::getContainer();
        $keys = [];

        foreach (['coreshop.model.price_rule_item.pimcore_class_name', 'coreshop.model.cart_price_rule_item.pimcore_class_name'] as $parameter) {
            if ($container?->hasParameter($parameter)) {
                $keys[] = (string) $container->getParameter($parameter);
            }
        }

        return array_values(array_unique($keys));
    }

    private function createFieldDefinition(string $name, string $title): array
    {
        return [
            'fieldtype' => 'coreShopMoney',
            'width' => '',
            'defaultValue' => null,
            'minValue' => null,
            'maxValue' => null,
            'name' => $name,
            'title' => $title,
            'tooltip' => '',
            'mandatory' => false,
            'noteditable' => false,
            'index' => false,
            'locked' => false,
            'style' => '',
            'permissions' => null,
            'datatype' => 'data',
            'relationType' => false,
            'invisible' => false,
            'visibleGridView' => false,
            'visibleSearch' => false,
        ];
    }
}
