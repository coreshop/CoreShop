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

namespace CoreShop\Bundle\CoreBundle\StudioBackend\DataAdapter;

use CoreShop\Bundle\CoreBundle\CoreExtension\StoreValues;
use CoreShop\Component\Core\Model\ProductStoreValuesInterface;
use CoreShop\Component\Store\Repository\StoreRepositoryInterface;
use JMS\Serializer\ArrayTransformerInterface;
use JMS\Serializer\SerializationContext;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\DataNormalizerInterface;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\Model\FieldContextData;
use Pimcore\Bundle\StudioBackendBundle\DataObject\Data\SetterDataInterface;
use Pimcore\Model\DataObject\ClassDefinition\Data;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\UserInterface;

final readonly class StoreValuesAdapter implements SetterDataInterface, DataNormalizerInterface
{
    public function __construct(
        private ArrayTransformerInterface $serializer,
        private StoreRepositoryInterface $storeRepository,
    ) {
    }

    public function normalize(
        mixed $value,
        Data $fieldDefinition,
    ): ?array {
        $storeData = [];
        $stores = $this->storeRepository->findAll();

        if (!is_array($value)) {
            // Return empty structure for all stores
            foreach ($stores as $store) {
                $currency = $store->getCurrency();
                $storeData[$store->getId()] = [
                    'name' => $store->getName(),
                    'currencySymbol' => $currency?->getSymbol() ?? '',
                    'values' => ['price' => 0],
                    'inherited' => false,
                    'inheritable' => false,
                ];
            }

            return $storeData;
        }

        foreach ($value as $storeValuesEntity) {
            if (!$storeValuesEntity instanceof ProductStoreValuesInterface) {
                continue;
            }

            $context = SerializationContext::create();
            $context->setSerializeNull(true);
            $context->setGroups(['Default', 'Detailed']);
            // Prices stay in the smallest unit of the currency (38312 for 383.12), the store values
            // widget converts them for display, and that is what the form expects back from Studio
            // (MoneyType, option "minor_units").
            $values = $this->serializer->toArray($storeValuesEntity, $context);

            $store = $storeValuesEntity->getStore();
            $currency = $store->getCurrency();

            $storeData[$store->getId()] = [
                'name' => $store->getName(),
                'currencySymbol' => $currency?->getSymbol(),
                'values' => $values,
                'inherited' => false,
                'inheritable' => false,
            ];
        }

        // Fill missing stores with empty values
        foreach ($stores as $store) {
            if (array_key_exists($store->getId(), $storeData)) {
                continue;
            }

            $currency = $store->getCurrency();
            $storeData[$store->getId()] = [
                'name' => $store->getName(),
                'currencySymbol' => $currency?->getSymbol() ?? '',
                'values' => ['price' => 0],
                'inherited' => false,
                'inheritable' => false,
            ];
        }

        return $storeData;
    }

    public function getDataForSetter(
        Concrete $element,
        Data $fieldDefinition,
        string $key,
        array $data,
        UserInterface $user,
        ?FieldContextData $contextData = null,
        bool $isPatch = false,
    ): mixed {
        if (!$fieldDefinition instanceof StoreValues) {
            return null;
        }

        if (!isset($data[$key]) || !is_array($data[$key])) {
            return null;
        }

        $formData = $this->transformDataForForm($data[$key]);

        return $fieldDefinition->getDataFromEditmode($formData, $element);
    }

    /**
     * Transform data from frontend format to the format expected by the Symfony form.
     *
     * Frontend sends:
     * - Nested 'values' object with price and productUnitDefinitionPrices
     * - productUnitDefinitionPrices.unitDefinition as object with id
     *
     * Form expects:
     * - Flat structure with price, productUnitDefinitionPrices at top level
     * - productUnitDefinitionPrices.unitDefinition as integer ID
     */
    private function transformDataForForm(array $data): array
    {
        $result = [];

        foreach ($data as $storeId => $storeData) {
            if (!is_array($storeData)) {
                continue;
            }

            $values = $storeData['values'] ?? [];
            $transformedStoreData = [];

            // Preserve the entity ID if it exists
            if (isset($values['id'])) {
                $transformedStoreData['id'] = $values['id'];
            }

            // An emptied price is a price of 0: the store values of a product always have a
            // price (ProductStoreValues::setPrice(int)), and a store without values is shown with
            // a price of 0 as well. An inherited store has no values of its own.
            if (true !== ($storeData['inherited'] ?? false)) {
                $transformedStoreData['price'] = $values['price'] ?? 0;
            }

            // Copy taxRule if exists
            if (isset($values['taxRule'])) {
                $transformedStoreData['taxRule'] = is_array($values['taxRule'])
                    ? ($values['taxRule']['id'] ?? null)
                    : $values['taxRule'];
            }

            // Transform productUnitDefinitionPrices
            if (isset($values['productUnitDefinitionPrices']) && is_array($values['productUnitDefinitionPrices'])) {
                $transformedStoreData['productUnitDefinitionPrices'] = array_map(
                    fn (array $priceData) => $this->transformUnitDefinitionPrice($priceData),
                    $values['productUnitDefinitionPrices'],
                );
            }

            $result[$storeId] = $transformedStoreData;
        }

        return $result;
    }

    /**
     * Transform a single unit definition price entry.
     */
    private function transformUnitDefinitionPrice(array $priceData): array
    {
        $result = [];

        if (isset($priceData['price'])) {
            $result['price'] = $priceData['price'];
        }

        if (isset($priceData['unitDefinition'])) {
            // Extract unitDefinition ID from object or use directly if already an ID
            $unitDef = $priceData['unitDefinition'];
            if (is_array($unitDef) && isset($unitDef['id'])) {
                $result['unitDefinition'] = (int) $unitDef['id'];
            } elseif (is_numeric($unitDef)) {
                $result['unitDefinition'] = (int) $unitDef;
            }
        }

        return $result;
    }
}
