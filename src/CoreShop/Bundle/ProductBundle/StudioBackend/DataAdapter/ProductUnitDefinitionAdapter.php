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

namespace CoreShop\Bundle\ProductBundle\StudioBackend\DataAdapter;

use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\DataNormalizerInterface;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\Model\FieldContextData;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\SetterDataInterface;
use Pimcore\Model\DataObject\ClassDefinition\Data;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\UserInterface;

/**
 * coreShopProductUnitDefinition: a reference to a unit definition of a product (e.g. of an order
 * item). The editor shows it read-only (unit name and conversion rate, getDataForEditmode()); what
 * comes back is the id of the unit definition.
 *
 * Without an adapter Studio neither shows nor saves a field.
 */
final readonly class ProductUnitDefinitionAdapter implements SetterDataInterface, DataNormalizerInterface
{
    public function getDataForSetter(
        Concrete $element,
        Data $fieldDefinition,
        string $key,
        array $data,
        UserInterface $user,
        ?FieldContextData $contextData = null,
        bool $isPatch = false,
    ): mixed {
        if (!array_key_exists($key, $data)) {
            return null;
        }

        $value = $data[$key];
        $id = is_array($value) ? ($value['id'] ?? null) : $value;

        return $fieldDefinition->getDataFromEditmode(is_numeric($id) ? (int) $id : null, $element);
    }

    public function normalize(mixed $value, Data $fieldDefinition): mixed
    {
        return $fieldDefinition->getDataForEditmode($value);
    }
}
