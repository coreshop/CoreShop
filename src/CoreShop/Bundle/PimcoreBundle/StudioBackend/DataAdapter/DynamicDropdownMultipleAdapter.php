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

namespace CoreShop\Bundle\PimcoreBundle\StudioBackend\DataAdapter;

use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\DataNormalizerInterface;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\Model\FieldContextData;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\SetterDataInterface;
use Pimcore\Model\DataObject\ClassDefinition\Data;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\Element\ElementInterface;
use Pimcore\Model\UserInterface;

/**
 * coreShopDynamicDropdownMultiple, coreShopItemSelector and coreShopSuperBoxSelect: the editor works
 * with the ids of the chosen objects, the field definition turns them into the objects
 * (getDataFromEditmode()).
 *
 * Without an adapter Studio neither shows nor saves a field.
 */
final readonly class DynamicDropdownMultipleAdapter implements SetterDataInterface, DataNormalizerInterface
{
    public function getDataForSetter(
        Concrete $element,
        Data $fieldDefinition,
        string $key,
        array $data,
        UserInterface $user,
        ?FieldContextData $contextData = null,
        bool $isPatch = false,
    ): ?array {
        if (!array_key_exists($key, $data)) {
            return null;
        }

        return $fieldDefinition->getDataFromEditmode($data[$key] ?? [], $element);
    }

    /**
     * @return int[]
     */
    public function normalize(mixed $value, Data $fieldDefinition): array
    {
        if (!is_iterable($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $element) {
            if ($element instanceof ElementInterface) {
                $ids[] = $element->getId();
            }
        }

        return $ids;
    }
}
