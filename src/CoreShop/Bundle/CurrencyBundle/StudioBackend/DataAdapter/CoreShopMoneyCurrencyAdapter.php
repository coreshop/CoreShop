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

namespace CoreShop\Bundle\CurrencyBundle\StudioBackend\DataAdapter;

use CoreShop\Bundle\CurrencyBundle\CoreExtension\MoneyCurrency;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\DataNormalizerInterface;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\Model\FieldContextData;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\SetterDataInterface;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Service\DataAdapterLoaderInterface;
use Pimcore\Model\DataObject\ClassDefinition\Data;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\UserInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Studio data adapter for the coreShopMoneyCurrency field type.
 *
 * Without it Studio has no adapter for the type and returns null, so the
 * stored amount never reaches the editor. The editor component
 * (DynamicTypeObjectDataCoreShopMoneyCurrency) works with the editmode
 * shape { value: <display amount>, currency: <currency id> }, which is what
 * MoneyCurrency::getDataForEditmode()/getDataFromEditmode() already produce
 * and consume.
 */
#[AutoconfigureTag(DataAdapterLoaderInterface::ADAPTER_TAG)]
final readonly class CoreShopMoneyCurrencyAdapter implements SetterDataInterface, DataNormalizerInterface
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
        if (!$fieldDefinition instanceof MoneyCurrency || !array_key_exists($key, $data)) {
            return null;
        }

        $value = $data[$key];

        if (!is_array($value) || !isset($value['currency']) || ($value['value'] ?? null) === null || $value['value'] === '') {
            return null;
        }

        return $fieldDefinition->getDataFromEditmode($value, $element);
    }

    public function normalize(mixed $value, Data $fieldDefinition): mixed
    {
        if (!$fieldDefinition instanceof MoneyCurrency) {
            return null;
        }

        return $fieldDefinition->getDataForEditmode($value);
    }
}
